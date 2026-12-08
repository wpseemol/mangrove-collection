<?php

namespace App\Livewire;

use App\Http\Requests\SubmitPaymentRequest;
use App\Http\Resources\PaymentAccountResource;
use App\Models\Order;
use App\Rules\TransactionId;
use App\Services\PaymentService;
use App\Support\Resources;
use App\Support\Wallets;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Lets the customer send a (new) wallet transaction ID when the order accepts one, e.g. after staff
 * could not verify the first one. Same rules as `POST /api/v1/orders/{orderNumber}/payment`.
 * Dispatches `order-updated` after a successful submission.
 */
class OrderPaymentPanel extends Component
{
    #[Locked]
    public string $orderNumber = '';

    /** Guests prove ownership with the phone number used on the order. */
    #[Locked]
    public ?string $phone = null;

    public ?string $method = null;

    /** @var array{account_id: int|string|null, transaction_id: string, sender_number: string} */
    public array $wallet = ['account_id' => null, 'transaction_id' => '', 'sender_number' => ''];

    public function mount(string $orderNumber, ?string $phone = null): void
    {
        $this->orderNumber = $orderNumber;
        $this->phone = $phone;

        $this->wallet['sender_number'] = (string) $this->order()->latestPayment?->sender_number;
    }

    /**
     * Wallets that have at least one active account, with their accounts as API arrays.
     *
     * @return list<array{method: string, accounts: list<array<string, mixed>>}>
     */
    #[Computed]
    public function wallets(): array
    {
        return app(PaymentService::class)->availableMethods()
            ->filter(fn (array $option) => $option['method']->isWallet())
            ->map(fn (array $option) => [
                'method' => $option['method']->value,
                'accounts' => Resources::many(PaymentAccountResource::collection($option['accounts'])),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array{method: string, accounts: list<array<string, mixed>>}|null
     */
    #[Computed]
    public function selected(): ?array
    {
        $current = $this->order()->payment_method->value;
        $wanted = $this->method ?? (Wallets::isWallet($current) ? $current : null);
        $wallets = collect($this->wallets());

        return $wallets->firstWhere('method', $wanted) ?? $wallets->first();
    }

    public function selectMethod(string $method): void
    {
        $this->method = $method;
        $this->wallet['account_id'] = null;
        $this->resetErrorBag();
    }

    public function submit(PaymentService $payments): void
    {
        $order = $this->order();
        $selected = $this->selected();

        if (! $selected) {
            return;
        }

        $this->wallet['transaction_id'] = Wallets::cleanTransactionId($this->wallet['transaction_id']);
        $this->wallet['sender_number'] = Wallets::cleanSenderDigits($this->wallet['sender_number']);
        $this->resetErrorBag();

        if ($errors = Wallets::validatePayment((string) $this->wallet['sender_number'], $this->wallet['transaction_id'])) {
            $this->setErrorBag($errors);

            return;
        }

        $key = 'order-payment:'.(auth()->id() ?: request()->ip());

        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->dispatch('toast', type: 'error', message: 'Too many attempts. Please try again in a minute.');

            return;
        }

        RateLimiter::hit($key, 60);

        $data = [
            'payment_account_id' => $this->wallet['account_id'] ?: ($selected['accounts'][0]['id'] ?? null),
            'transaction_id' => TransactionId::normalize($this->wallet['transaction_id']),
            'payment_sender_number' => (string) $this->wallet['sender_number'],
        ];

        try {
            $request = new SubmitPaymentRequest;
            Validator::make($data, Arr::except($request->rules(), 'phone'), [], $request->attributes())->validate();

            $payments->resubmit($order, (int) $data['payment_account_id'], $data['transaction_id'], $data['payment_sender_number']);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->errors());

            if (array_diff(array_keys($e->errors()), ['payment_account_id', 'transaction_id', 'payment_sender_number']) !== []) {
                $this->dispatch('toast', type: 'error', message: collect($e->errors())->flatten()->first());
            }

            return;
        }

        $this->dispatch('toast', type: 'success', message: 'Thanks! We will verify your payment shortly.');
        $this->dispatch('order-updated');
    }

    protected function order(): Order
    {
        $order = Order::query()->with('latestPayment')->where('order_number', $this->orderNumber)->first();

        abort_unless(app(PaymentService::class)->canSubmitFor($order, auth()->user(), $this->phone), 404);

        return $order;
    }

    public function render(): View
    {
        $selected = $this->selected();
        $accountIds = array_column($selected['accounts'] ?? [], 'id');

        if (! in_array((int) $this->wallet['account_id'], $accountIds, true)) {
            $this->wallet['account_id'] = $accountIds[0] ?? null;
        }

        return view('livewire.order-payment-panel', [
            'order' => $this->order(),
            'selected' => $selected,
            'wallets' => $this->wallets(),
        ]);
    }
}
