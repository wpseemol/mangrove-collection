<?php

namespace App\Livewire\Pages;

use App\Services\CartService;
use App\Support\Seo;
use App\Support\Site;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Cart extends Component
{
    /** @var array<int|string, int> Quantity per variant id, bound to the steppers. */
    public array $quantities = [];

    public function mount(CartService $cart): void
    {
        $removed = $cart->refresh();

        if ($removed !== []) {
            $this->dispatch('toast',
                type: 'info',
                message: count($removed) === 1 ? 'An item in your cart is no longer available.' : 'Some items in your cart are no longer available.',
                description: implode(', ', $removed),
            );
            $this->cartUpdated($cart);
        }

        $this->syncQuantities($cart);
    }

    public function updatedQuantities(mixed $quantity, int|string $variantId): void
    {
        $cart = app(CartService::class);
        $cart->setQuantity((int) $variantId, max(1, (int) $quantity));

        $this->syncQuantities($cart);
        $this->cartUpdated($cart);
    }

    public function toggleSelected(int $variantId, CartService $cart): void
    {
        $cart->toggleSelected($variantId);
    }

    public function selectAll(CartService $cart): void
    {
        $cart->selectAll();
    }

    public function deselectAll(CartService $cart): void
    {
        $cart->deselectAll();
    }

    public function remove(int $variantId, CartService $cart): void
    {
        $cart->remove($variantId);

        $this->syncQuantities($cart);
        $this->cartUpdated($cart);
    }

    public function clear(CartService $cart): void
    {
        $cart->clear();

        $this->syncQuantities($cart);
        $this->cartUpdated($cart);
    }

    protected function syncQuantities(CartService $cart): void
    {
        $this->quantities = array_column($cart->items(), 'quantity', 'variant_id');
    }

    protected function cartUpdated(CartService $cart): void
    {
        $this->dispatch('cart-updated', count: $cart->count(), subtotal: Site::price($cart->subtotal()));
    }

    public function render(): View
    {
        $cart = app(CartService::class);
        $selectedIds = $cart->selectedIds();
        $selectedSubtotal = $cart->selectedSubtotal();

        return view('livewire.pages.cart', [
            'items' => $cart->items(),
            'count' => $cart->count(),
            'selectedIds' => $selectedIds,
            'selectedCount' => $cart->selectedCount(),
            'selectedLineCount' => count($selectedIds),
            'hasSelected' => $cart->hasSelectedItems(),
            'subtotal' => $selectedSubtotal,
            'threshold' => Site::setting('free_shipping_threshold'),
        ])->layout('layouts::app', [
            'seo' => Seo::make('Your cart', 'Review the products in your Mangrove Collection cart and continue to checkout.')
                ->path('/cart')
                ->noindex(),
        ]);
    }
}
