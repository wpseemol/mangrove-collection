<?php

namespace App\Livewire\Pages;

use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Support\Format;
use App\Support\Resources;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

class OrderSuccess extends Component
{
    #[Url(as: 'number', except: '')]
    public string $orderNumber = '';

    /**
     * Guests can't fetch their order again without the phone, so the order placed in this session is shown from there.
     *
     * @return array<string, mixed>|null
     */
    protected function lastOrder(): ?array
    {
        $last = session(Checkout::LAST_ORDER_KEY);

        if (! is_array($last) || $this->orderNumber === '' || ($last['order_number'] ?? null) !== $this->orderNumber) {
            return null;
        }

        $order = Order::query()->with(['items', 'latestPayment'])->find($last['id'] ?? null);

        return $order ? Resources::one(new OrderResource($order)) : null;
    }

    public function render(): View
    {
        $order = $this->lastOrder();

        return view('livewire.pages.order-success', [
            'order' => $order,
            'signedIn' => auth()->check(),
            'nextStep' => ($order['payment_status'] ?? null) === 'verifying'
                ? 'We are verifying your '.Format::paymentMethod($order['payment_method']).' payment and will confirm your order as soon as it is done.'
                : 'We will call you shortly to confirm it.',
        ])->layout('layouts::app', [
            'seo' => Seo::make('Order placed', 'Thank you for your order from Mangrove Collection.')->noindex(),
        ]);
    }
}
