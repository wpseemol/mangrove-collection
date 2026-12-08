<?php

namespace App\Livewire;

use App\Services\CartService;
use App\Support\Catalog;
use App\Support\Site;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Lives in the layout and handles "Add to cart" / "Buy now" from anywhere on the page:
 *
 *   Livewire.dispatch('cart-add', { variantId: 12, quantity: 1, buyNow: false, slug: 'hilsa' })
 *
 * Afterwards it dispatches `cart-updated` (with `count`) so the header badges refresh,
 * and opens the right-side mini-cart drawer only for a successful add (not buy-now,
 * quantity edits, or header/mobile cart navigation — those go to the cart page).
 */
class CartManager extends Component
{
    public bool $open = false;

    /** @var array<int|string, int> Quantity per variant id, bound to the steppers. */
    public array $quantities = [];

    public function mount(CartService $cart): void
    {
        // Never reopen the drawer after a full page load / refresh.
        $this->open = false;
        $this->syncQuantities($cart);
    }

    #[On('cart-add')]
    public function add(?int $variantId = null, int $quantity = 1, bool $buyNow = false, ?string $slug = null): void
    {
        if ($variantId === null) {
            // Products without a purchasable variant: let the customer choose on the product page.
            if ($slug) {
                $this->redirect(Catalog::productUrl($slug), navigate: true);
            }

            return;
        }

        $cart = app(CartService::class);
        $line = $cart->add($variantId, max(1, $quantity));

        if ($line === null) {
            $this->dispatch('toast', type: 'error', message: 'This product is currently out of stock.');

            return;
        }

        $this->syncQuantities($cart);
        $this->cartUpdated($cart);

        if ($buyNow) {
            $this->redirectRoute('checkout', navigate: true);

            return;
        }

        $this->open = true;

        $this->dispatch('toast',
            type: 'success',
            message: 'Added to cart',
            description: $line['name'],
        );
    }

    #[On('cart-open')]
    public function show(CartService $cart): void
    {
        $this->refreshCart($cart);
        $this->open = true;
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

    protected function refreshCart(CartService $cart): void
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

        return view('livewire.cart-manager', [
            'items' => $cart->items(),
            'count' => $cart->count(),
            'selectedIds' => $selectedIds,
            'selectedCount' => $cart->selectedCount(),
            'selectedLineCount' => count($selectedIds),
            'hasSelected' => $cart->hasSelectedItems(),
            'subtotal' => $cart->selectedSubtotal(),
        ]);
    }
}
