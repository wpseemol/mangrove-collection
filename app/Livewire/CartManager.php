<?php

namespace App\Livewire;

use App\Services\CartService;
use App\Support\Catalog;
use App\Support\Site;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Lives in the layout and handles "Add to cart" / "Buy now" from anywhere on the page:
 *
 *   Livewire.dispatch('cart-add', { variantId: 12, quantity: 1, buyNow: false, slug: 'hilsa' })
 *
 * Afterwards it dispatches `cart-updated` (with `count`) so the header badges refresh.
 */
class CartManager extends Component
{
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

        $this->dispatch('cart-updated', count: $cart->count(), subtotal: Site::price($cart->subtotal()));

        if ($buyNow) {
            $this->redirectRoute('checkout', navigate: true);

            return;
        }

        $this->dispatch('toast',
            type: 'success',
            message: 'Added to cart',
            description: $line['name'],
            action: ['label' => 'View cart', 'href' => route('cart')],
        );
    }

    public function render(): string
    {
        return '<div hidden></div>';
    }
}
