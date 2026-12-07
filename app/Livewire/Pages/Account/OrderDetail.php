<?php

namespace App\Livewire\Pages\Account;

use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use App\Support\Resources;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class OrderDetail extends Component
{
    #[Locked]
    public string $orderNumber = '';

    public function mount(string $orderNumber): void
    {
        $this->orderNumber = $orderNumber;

        if (auth()->user()?->isStaff()) {
            $this->redirect(route('dashboard'));

            return;
        }

        $this->order();
    }

    public function cancel(OrderService $orders): void
    {
        try {
            $orders->cancel($this->order());
        } catch (ValidationException $e) {
            $this->dispatch('toast', type: 'error', message: collect($e->errors())->flatten()->first());

            return;
        }

        $this->dispatch('toast', type: 'success', message: 'Your order has been cancelled.');
    }

    #[On('order-updated')]
    public function refreshOrder(): void
    {
        // Re-rendering reloads the order with its new payment status.
    }

    /**
     * Only the signed-in customer's own orders; anything else is a 404.
     */
    protected function order(): Order
    {
        return auth()->user()->orders()->where('order_number', $this->orderNumber)->with(['items', 'latestPayment'])->firstOrFail();
    }

    public function render(): View
    {
        return view('livewire.pages.account.order-detail', [
            'order' => Resources::one(new OrderResource($this->order())),
        ])->layout('layouts::app', ['seo' => Seo::make('Order details')->noindex()]);
    }
}
