<?php

namespace App\Livewire\Pages;

use App\Services\CartService;
use App\Services\CouponService;
use App\Services\OrderService;
use App\Support\Seo;
use App\Support\Site;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Cart extends Component
{
    /** @var array<int|string, int> Quantity per variant id, bound to the steppers. */
    public array $quantities = [];

    public string $coupon = '';

    public ?string $appliedCoupon = null;

    /** Include estimated delivery in the cart total. */
    public bool $includeDelivery = true;

    /** Apply the remembered coupon to the cart total. */
    public bool $includeCoupon = true;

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
        $this->restoreCoupon($cart);
    }

    public function updatedQuantities(mixed $quantity, int|string $variantId): void
    {
        $cart = app(CartService::class);
        $cart->setQuantity((int) $variantId, max(1, (int) $quantity));

        $this->syncQuantities($cart);
        $this->cartUpdated($cart);
        $this->revalidateCoupon($cart);
    }

    public function toggleSelected(int $variantId, CartService $cart): void
    {
        $cart->toggleSelected($variantId);
        $this->revalidateCoupon($cart);
    }

    public function selectAll(CartService $cart): void
    {
        $cart->selectAll();
        $this->revalidateCoupon($cart);
    }

    public function deselectAll(CartService $cart): void
    {
        $cart->deselectAll();
        $this->clearCoupon();
    }

    public function remove(int $variantId, CartService $cart): void
    {
        $cart->remove($variantId);

        $this->syncQuantities($cart);
        $this->cartUpdated($cart);
        $this->revalidateCoupon($cart);
    }

    public function clear(CartService $cart): void
    {
        $cart->clear();

        $this->syncQuantities($cart);
        $this->cartUpdated($cart);
        $this->clearCoupon();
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
        $this->includeCoupon = true;
        $this->resetErrorBag('coupon');
    }

    public function toggleDelivery(): void
    {
        $this->includeDelivery = ! $this->includeDelivery;
    }

    public function toggleCoupon(): void
    {
        if (! $this->appliedCoupon) {
            return;
        }

        $this->includeCoupon = ! $this->includeCoupon;
    }

    protected function syncQuantities(CartService $cart): void
    {
        $this->quantities = array_column($cart->items(), 'quantity', 'variant_id');
    }

    protected function cartUpdated(CartService $cart): void
    {
        $this->dispatch('cart-updated', count: $cart->count(), subtotal: Site::price($cart->subtotal()));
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

    protected function revalidateCoupon(CartService $cart): void
    {
        if (! $this->appliedCoupon) {
            return;
        }

        if (! $cart->hasSelectedItems()) {
            $this->forgetCoupon();

            return;
        }

        try {
            app(CouponService::class)->apply($this->appliedCoupon, $cart->selectedSubtotal());
        } catch (ValidationException) {
            $this->forgetCoupon();
        }
    }

    protected function rememberCoupon(string $code): void
    {
        $this->coupon = $code;
        $this->appliedCoupon = $code;
        $this->includeCoupon = true;
        session([CartService::SESSION_COUPON_KEY => $code]);
    }

    protected function forgetCoupon(): void
    {
        $this->coupon = '';
        $this->appliedCoupon = null;
        $this->includeCoupon = true;
        session()->forget(CartService::SESSION_COUPON_KEY);
    }

    /**
     * Selected-line quote: catalog subtotal and estimated delivery for the default shipping method.
     *
     * @return array{subtotal: float, shipping: float, free_shipping: bool}
     */
    protected function estimate(CartService $cart): array
    {
        if (! $cart->hasSelectedItems()) {
            return ['subtotal' => 0.0, 'shipping' => 0.0, 'free_shipping' => false];
        }

        $quote = app(OrderService::class)->quote($cart->checkoutItems());
        $shipping = (float) ($quote['shipping'][0]['cost'] ?? 0);

        return [
            'subtotal' => (float) $quote['subtotal'],
            'shipping' => $shipping,
            'free_shipping' => (bool) $quote['free_shipping'],
        ];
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
        $selectedIds = $cart->selectedIds();
        $estimate = $this->estimate($cart);
        $subtotal = $estimate['subtotal'];
        $shipping = $estimate['shipping'];
        $freeShipping = $estimate['free_shipping'] || $shipping <= 0;
        $discount = $this->discountAmount($subtotal);
        $hasCoupon = $this->appliedCoupon !== null && $discount > 0;
        $includeDelivery = $freeShipping ? true : $this->includeDelivery;
        $includeCoupon = $hasCoupon ? $this->includeCoupon : true;

        $chargedShipping = ($includeDelivery && ! $freeShipping) ? $shipping : 0.0;
        $chargedDiscount = ($includeCoupon && $hasCoupon) ? $discount : 0.0;
        $totalWithoutDelivery = $subtotal;
        $totalWithDelivery = round($subtotal + $shipping, 2);
        $totalWithoutCoupon = round($subtotal + $chargedShipping, 2);
        $totalWithCoupon = round($subtotal + $chargedShipping - $discount, 2);
        $total = round($subtotal + $chargedShipping - $chargedDiscount, 2);

        return view('livewire.pages.cart', [
            'items' => $cart->items(),
            'count' => $cart->count(),
            'selectedIds' => $selectedIds,
            'selectedCount' => $cart->selectedCount(),
            'selectedLineCount' => count($selectedIds),
            'hasSelected' => $cart->hasSelectedItems(),
            'subtotal' => $subtotal,
            'shippingCost' => $shipping,
            'freeShipping' => $freeShipping,
            'includeDelivery' => $includeDelivery,
            'includeCoupon' => $includeCoupon,
            'discount' => $discount,
            'hasCoupon' => $hasCoupon,
            'totalWithoutDelivery' => $totalWithoutDelivery,
            'totalWithDelivery' => $totalWithDelivery,
            'totalWithoutCoupon' => $totalWithoutCoupon,
            'totalWithCoupon' => $totalWithCoupon,
            'total' => $total,
            'threshold' => Site::setting('free_shipping_threshold'),
        ])->layout('layouts::app', [
            'seo' => Seo::make('Your cart', 'Review the products in your Mangrove Collection cart and continue to checkout.')
                ->path('/cart')
                ->noindex(),
        ]);
    }
}
