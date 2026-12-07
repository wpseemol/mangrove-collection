<?php

namespace App\Livewire\Pages;

use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\CheckoutService;
use App\Support\Resources;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

class TrackOrder extends Component
{
    #[Url(as: 'number', except: '')]
    public string $orderNumber = '';

    public string $phone = '';

    /** The order found by the last lookup, and the phone it was verified with. */
    #[Locked]
    public ?int $trackedOrderId = null;

    #[Locked]
    public ?string $verifiedPhone = null;

    /** Shown in the alert when the lookup fails. */
    public ?string $lookupError = null;

    public function track(CheckoutService $checkout): void
    {
        $this->trackedOrderId = null;
        $this->verifiedPhone = null;
        $this->lookupError = null;

        $this->orderNumber = trim($this->orderNumber);
        $this->phone = trim($this->phone);

        $key = 'track-order:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 20)) {
            $this->lookupError = 'Too Many Attempts.';

            return;
        }

        RateLimiter::hit($key, 60);

        $data = $this->validate();
        $order = $checkout->track($data['orderNumber'], $data['phone']);

        if (! $order) {
            $this->lookupError = "We couldn't find an order with that number and phone. Please check and try again.";

            return;
        }

        $this->trackedOrderId = $order->id;
        $this->verifiedPhone = $data['phone'];
    }

    /**
     * Livewire validates the public properties, so map the API field names onto them.
     *
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        $rules = CheckoutService::trackingRules();

        return ['orderNumber' => $rules['order_number'], 'phone' => $rules['phone']];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return ['orderNumber' => 'order number'];
    }

    #[On('order-updated')]
    public function refreshOrder(): void
    {
        // Re-rendering reloads the order with its new payment status.
    }

    public function render(): View
    {
        $order = $this->trackedOrderId
            ? Order::query()->with(['items', 'latestPayment'])->whereKey($this->trackedOrderId)->where('customer_phone', $this->verifiedPhone)->first()
            : null;

        return view('livewire.pages.track-order', [
            'order' => $order ? Resources::one(new OrderResource($order)) : null,
        ])->layout('layouts::app', [
            'seo' => Seo::make('Track Your Order', 'Check the delivery status of your Mangrove Collection order with your order number and phone number.')
                ->path('/track-order')
                ->noindex(),
        ]);
    }
}
