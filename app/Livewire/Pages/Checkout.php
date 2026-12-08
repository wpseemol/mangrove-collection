<?php

namespace App\Livewire\Pages;

use App\Http\Resources\AddressResource;
use App\Http\Resources\PaymentAccountResource;
use App\Http\Resources\ShippingMethodResource;
use App\Models\ShippingMethod;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\CouponService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Support\Resources;
use App\Support\Seo;
use App\Support\Site;
use App\Support\Wallets;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Checkout extends Component
{
    public const NEW_ADDRESS = 'new';

    /** Session key holding the order just placed, so the confirmation page can show it (guests can't fetch it again). */
    public const LAST_ORDER_KEY = 'checkout.last_order';

    /** Saved address id, or "new". */
    public string $addressChoice = self::NEW_ADDRESS;

    /** @var array{name: string, email: string, phone: string, region: string, city: string, zone: string, landmark: string, full_address: string, latitude: float|string|null, longitude: float|string|null} */
    public array $address = ['name' => '', 'email' => '', 'phone' => '', 'region' => '', 'city' => '', 'zone' => '', 'landmark' => '', 'full_address' => '', 'latitude' => null, 'longitude' => null];

    public bool $saveAddress = true;

    public string $shippingId = '';

    public string $payment = '';

    /** @var array{account_id: int|string|null, transaction_id: string, sender_number: string} */
    public array $wallet = ['account_id' => null, 'transaction_id' => '', 'sender_number' => ''];

    public string $note = '';

    /** @var array<int|string, int> Quantity per variant id, bound to the steppers. */
    public array $quantities = [];

    public string $coupon = '';

    public ?string $appliedCoupon = null;

    public function mount(CartService $cart): void
    {
        $removed = $cart->refresh();

        if ($removed !== []) {
            $this->dispatch('toast',
                type: 'info',
                message: count($removed) === 1 ? 'An item in your cart is no longer available.' : 'Some items in your cart are no longer available.',
                description: implode(', ', $removed),
            );
            $this->dispatch('cart-updated', count: $cart->count(), subtotal: Site::price($cart->subtotal()));
        }

        if (! $cart->isEmpty() && ! $cart->hasSelectedItems()) {
            $this->dispatch('toast', type: 'error', message: 'Select at least one item to checkout.');
            $this->redirectRoute('cart', navigate: true);

            return;
        }

        $this->syncQuantities($cart);
        $this->restoreCoupon($cart);

        if ($user = auth()->user()) {
            $this->address = [...$this->address, 'name' => (string) $user->name, 'email' => (string) $user->email, 'phone' => (string) $user->phone];
        }

        $default = collect($this->savedAddresses)->firstWhere('is_default', true) ?? ($this->savedAddresses[0] ?? null);
        $this->addressChoice = $default ? (string) $default['id'] : self::NEW_ADDRESS;

        if ($default) {
            $this->address['latitude'] = $default['latitude'] ?? null;
            $this->address['longitude'] = $default['longitude'] ?? null;
        }
    }

    public function updatedQuantities(mixed $quantity, int|string $variantId): void
    {
        $cart = app(CartService::class);
        $cart->setQuantity((int) $variantId, max(1, (int) $quantity));
        $this->afterCartChange($cart);
    }

    public function removeItem(int $variantId, CartService $cart): void
    {
        $cart->remove($variantId);
        $this->afterCartChange($cart);

        if ($cart->isEmpty() || ! $cart->hasSelectedItems()) {
            $this->redirectRoute('cart', navigate: true);
        }
    }

    public function applyCoupon(CouponService $coupons, CartService $cart): void
    {
        $this->resetErrorBag('coupon');

        try {
            $applied = $coupons->apply($this->coupon, $cart->selectedSubtotal());
        } catch (ValidationException $e) {
            $this->forgetCoupon();
            $this->setErrorBag($e->errors());

            return;
        }

        $this->rememberCoupon($applied['code']);
        $this->dispatch('toast', type: 'success', message: 'Coupon applied.');
    }

    public function clearCoupon(): void
    {
        $this->forgetCoupon();
        $this->resetErrorBag('coupon');
    }

    public function updatedAddressChoice(string $value): void
    {
        if ($value === self::NEW_ADDRESS) {
            return;
        }

        $saved = collect($this->savedAddresses)->firstWhere('id', (int) $value);

        if ($saved) {
            $this->address['latitude'] = $saved['latitude'] ?? null;
            $this->address['longitude'] = $saved['longitude'] ?? null;
        }
    }

    public function setLocation(float $latitude, float $longitude): void
    {
        $this->address['latitude'] = round($latitude, 7);
        $this->address['longitude'] = round($longitude, 7);
    }

    public function clearLocation(): void
    {
        $this->address['latitude'] = null;
        $this->address['longitude'] = null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function savedAddresses(): array
    {
        $user = auth()->user();

        return $user ? Resources::many(AddressResource::collection($user->addresses()->orderByDesc('is_default')->latest()->get())) : [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function shippingMethods(): array
    {
        return Resources::many(ShippingMethodResource::collection(
            ShippingMethod::query()->active()->orderBy('sort_order')->orderBy('price')->get()
        ));
    }

    /**
     * Cash on delivery (when enabled) and every wallet with an active account, like `GET /api/v1/payment-methods`.
     *
     * @return list<array{method: string, accounts: list<array<string, mixed>>}>
     */
    #[Computed]
    public function paymentOptions(): array
    {
        return app(PaymentService::class)->availableMethods()
            ->map(fn (array $option) => [
                'method' => $option['method']->value,
                'accounts' => Resources::many(PaymentAccountResource::collection($option['accounts'])),
            ])
            ->all();
    }

    /**
     * Live prices and delivery charges, priced exactly like the order will be (`POST /api/v1/checkout/quote`).
     *
     * @return array{subtotal: float, free_shipping: bool, shipping: array<int, float>}
     */
    #[Computed]
    public function quote(): array
    {
        $cart = app(CartService::class);
        $key = 'checkout-quote:'.(auth()->id() ?: request()->ip());

        if ($cart->isEmpty() || ! $cart->hasSelectedItems() || RateLimiter::tooManyAttempts($key, 60)) {
            return $this->estimate($cart);
        }

        RateLimiter::hit($key, 60);
        $quote = app(OrderService::class)->quote($cart->checkoutItems());

        return [
            'subtotal' => (float) $quote['subtotal'],
            'free_shipping' => (bool) $quote['free_shipping'],
            'shipping' => array_column($quote['shipping'], 'cost', 'id'),
        ];
    }

    public function updatedPayment(): void
    {
        $this->wallet['account_id'] = null;
        $this->resetErrorBag(['payment_account_id', 'transaction_id', 'payment_sender_number']);
    }

    public function placeOrder(CartService $cart, CheckoutService $checkout): void
    {
        if ($cart->isEmpty() || ! $cart->hasSelectedItems()) {
            if (! $cart->isEmpty()) {
                $this->dispatch('toast', type: 'error', message: 'Select at least one item to checkout.');
                $this->redirectRoute('cart', navigate: true);
            }

            return;
        }

        $payment = $this->selectedPayment();
        $payingByWallet = Wallets::isWallet($payment);
        $this->resetErrorBag();

        if ($payingByWallet) {
            $this->wallet['transaction_id'] = Wallets::cleanTransactionId($this->wallet['transaction_id']);
            $this->wallet['sender_number'] = Wallets::cleanSenderDigits($this->wallet['sender_number']);

            if ($errors = Wallets::validatePayment((string) $this->wallet['sender_number'], $this->wallet['transaction_id'])) {
                $this->setErrorBag($errors);
                $this->dispatch('toast', type: 'error', message: 'Please enter your payment details.');
                $this->js("document.getElementById('payment-section')?.scrollIntoView({ behavior: 'smooth', block: 'start' })");

                return;
            }
        }

        $user = auth()->user();
        $key = 'checkout:'.($user?->id ?: request()->ip());

        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->dispatch('toast', type: 'error', message: 'Too many attempts. Please try again in a minute.');

            return;
        }

        RateLimiter::hit($key, 60);

        $usingSaved = $this->addressChoice !== self::NEW_ADDRESS;
        $accounts = collect($this->paymentOptions)->firstWhere('method', $payment)['accounts'] ?? [];

        $latitude = $this->address['latitude'] !== null && $this->address['latitude'] !== '' ? (float) $this->address['latitude'] : null;
        $longitude = $this->address['longitude'] !== null && $this->address['longitude'] !== '' ? (float) $this->address['longitude'] : null;

        $input = [
            'items' => $cart->checkoutItems(),
            'shipping_method_id' => $this->selectedShipping()['id'] ?? null,
            'payment_method' => $payment,
            'payment_account_id' => $payingByWallet ? ($this->wallet['account_id'] ?: ($accounts[0]['id'] ?? null)) : null,
            'transaction_id' => $payingByWallet ? $this->wallet['transaction_id'] : null,
            'payment_sender_number' => $payingByWallet ? (string) $this->wallet['sender_number'] : null,
            'customer_note' => $this->clean($this->note),
            'coupon' => $this->appliedCoupon,
            'latitude' => $latitude,
            'longitude' => $longitude,
            ...($usingSaved
                ? ['address_id' => $this->addressChoice]
                : [
                    'address' => [
                        ...array_map($this->clean(...), Arr::except($this->address, ['latitude', 'longitude'])),
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                    ],
                    'save_address' => $user !== null && $this->saveAddress,
                ]),
        ];

        try {
            $order = $checkout->place($checkout->validate($input, $user), $user);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->errors());
            $this->dispatch('toast', type: 'error', message: 'Please fix the highlighted fields.');
            $this->js("window.scrollTo({ top: 0, behavior: 'smooth' })");

            return;
        }

        session()->put(self::LAST_ORDER_KEY, ['id' => $order->id, 'order_number' => $order->order_number]);
        $cart->removeSelected();
        $this->forgetCoupon();

        $this->dispatch('cart-updated', count: $cart->count(), subtotal: Site::price($cart->subtotal()));
        $this->redirectRoute('order-success', ['number' => $order->order_number], navigate: true);
    }

    /**
     * Same as the TrimStrings / ConvertEmptyStringsToNull middleware do for API requests.
     */
    protected function clean(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function selectedShipping(): ?array
    {
        $methods = collect($this->shippingMethods);

        return $methods->first(fn (array $method) => (string) $method['id'] === $this->shippingId) ?? $methods->first();
    }

    protected function selectedPayment(): ?string
    {
        $methods = array_column($this->paymentOptions, 'method');

        return in_array($this->payment, $methods, true) ? $this->payment : ($methods[0] ?? null);
    }

    /**
     * Fallback when the quote limit is hit: cart prices and each method's base rate.
     *
     * @return array{subtotal: float, free_shipping: bool, shipping: array<int, float>}
     */
    protected function estimate(CartService $cart): array
    {
        $subtotal = round($cart->selectedSubtotal(), 2);
        $threshold = Site::setting('free_shipping_threshold');
        $free = $threshold !== null && $threshold > 0 && $subtotal >= $threshold;

        return [
            'subtotal' => $subtotal,
            'free_shipping' => $free,
            'shipping' => collect($this->shippingMethods)->mapWithKeys(fn (array $method) => [$method['id'] => $free ? 0.0 : (float) $method['price']])->all(),
        ];
    }

    protected function syncQuantities(CartService $cart): void
    {
        $this->quantities = array_column($cart->selectedItems(), 'quantity', 'variant_id');
    }

    protected function restoreCoupon(CartService $cart): void
    {
        $code = session(CartService::SESSION_COUPON_KEY);

        if (! is_string($code) || $code === '' || ! $cart->hasSelectedItems()) {
            return;
        }

        try {
            $applied = app(CouponService::class)->apply($code, $cart->selectedSubtotal());
        } catch (ValidationException) {
            $this->forgetCoupon();

            return;
        }

        $this->rememberCoupon($applied['code']);
    }

    protected function rememberCoupon(string $code): void
    {
        $this->coupon = $code;
        $this->appliedCoupon = $code;
        session([CartService::SESSION_COUPON_KEY => $code]);
    }

    protected function forgetCoupon(): void
    {
        $this->coupon = '';
        $this->appliedCoupon = null;
        session()->forget(CartService::SESSION_COUPON_KEY);
    }

    protected function afterCartChange(CartService $cart): void
    {
        $this->syncQuantities($cart);
        unset($this->quote);
        $this->dispatch('cart-updated', count: $cart->count(), subtotal: Site::price($cart->subtotal()));

        if ($this->appliedCoupon) {
            try {
                app(CouponService::class)->apply($this->appliedCoupon, $cart->selectedSubtotal());
            } catch (ValidationException) {
                $this->forgetCoupon();
            }
        }
    }

    protected function discountAmount(float $subtotal): float
    {
        if (! $this->appliedCoupon) {
            return 0.0;
        }

        try {
            return app(CouponService::class)->apply($this->appliedCoupon, $subtotal)['discount'];
        } catch (ValidationException) {
            return 0.0;
        }
    }

    public function render(): View
    {
        $cart = app(CartService::class);
        $this->syncQuantities($cart);
        $quote = $this->quote;
        $shipping = $this->selectedShipping();
        $payment = $this->selectedPayment();
        $this->shippingId = (string) ($shipping['id'] ?? '');
        $this->payment = (string) $payment;
        $shippingCost = $shipping ? (float) ($quote['shipping'][$shipping['id']] ?? $shipping['price']) : 0.0;
        $discount = $this->discountAmount((float) $quote['subtotal']);
        $total = round($quote['subtotal'] + $shippingCost - $discount, 2);
        $walletAccounts = collect($this->paymentOptions)->firstWhere('method', $payment)['accounts'] ?? [];

        if (Wallets::isWallet($payment) && ! in_array((int) $this->wallet['account_id'], array_column($walletAccounts, 'id'), true)) {
            $this->wallet['account_id'] = $walletAccounts[0]['id'] ?? null;
        }

        return view('livewire.pages.checkout', [
            'items' => $cart->selectedItems(),
            'signedIn' => auth()->check(),
            'addresses' => $this->savedAddresses,
            'shippingMethods' => $this->shippingMethods,
            'paymentOptions' => $this->paymentOptions,
            'selectedShipping' => $shipping,
            'selectedPayment' => $payment,
            'walletAccounts' => $walletAccounts,
            'quote' => $quote,
            'shippingCost' => $shippingCost,
            'discount' => $discount,
            'total' => $total,
            'itemErrors' => collect($this->getErrorBag()->messages())
                ->filter(fn (array $messages, string $key) => str_starts_with($key, 'items'))
                ->flatten()
                ->unique()
                ->values()
                ->all(),
        ])->layout('layouts::app', [
            'seo' => Seo::make('Checkout', 'Enter your delivery details and place your Mangrove Collection order securely.')
                ->path('/checkout')
                ->noindex(),
        ]);
    }
}
