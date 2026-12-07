<?php

namespace App\Services;

use App\Models\ProductVariant;
use Illuminate\Contracts\Session\Session;

/**
 * The shopping cart, kept in the visitor's session (guests and signed-in customers alike).
 *
 * Each item: variant_id, product_id, slug, name, variant_title, image, price, stock, quantity.
 */
class CartService
{
    public const SESSION_KEY = 'cart.items';

    public const MAX_QUANTITY = 100;

    public const MAX_LINES = 50;

    public function __construct(protected Session $session) {}

    /**
     * @return list<array{variant_id: int, product_id: int, slug: string, name: string, variant_title: ?string, image: ?string, price: float, stock: ?int, quantity: int}>
     */
    public function items(): array
    {
        return array_values($this->session->get(self::SESSION_KEY, []));
    }

    public function count(): int
    {
        return array_sum(array_column($this->items(), 'quantity'));
    }

    public function subtotal(): float
    {
        return array_sum(array_map(fn (array $item) => $item['price'] * $item['quantity'], $this->items()));
    }

    public function isEmpty(): bool
    {
        return $this->items() === [];
    }

    /**
     * Adds a published, in-stock variant. Returns the cart line, or null when the variant can't be bought.
     *
     * @return array<string, mixed>|null
     */
    public function add(int $variantId, int $quantity = 1): ?array
    {
        $variant = $this->buyableVariant($variantId);

        if (! $variant || ! $variant->hasStockFor(1)) {
            return null;
        }

        $items = $this->session->get(self::SESSION_KEY, []);
        $existing = $items[$variant->id]['quantity'] ?? 0;

        if ($existing === 0 && count($items) >= self::MAX_LINES) {
            return null;
        }

        $product = $variant->product;

        $items[$variant->id] = [
            'variant_id' => $variant->id,
            'product_id' => $product->id,
            'slug' => $product->slug,
            'name' => $product->name,
            'variant_title' => $product->variants()->count() > 1 ? $variant->title : null,
            'image' => $product->thumbnail,
            'price' => (float) $variant->price,
            'stock' => $variant->stock,
            'quantity' => $this->clamp($existing + $quantity, $variant->stock),
        ];

        $this->session->put(self::SESSION_KEY, $items);

        return $items[$variant->id];
    }

    public function setQuantity(int $variantId, int $quantity): void
    {
        $items = $this->session->get(self::SESSION_KEY, []);

        if (isset($items[$variantId])) {
            $items[$variantId]['quantity'] = $this->clamp($quantity, $items[$variantId]['stock']);
            $this->session->put(self::SESSION_KEY, $items);
        }
    }

    public function remove(int $variantId): void
    {
        $items = $this->session->get(self::SESSION_KEY, []);
        unset($items[$variantId]);
        $this->session->put(self::SESSION_KEY, $items);
    }

    public function clear(): void
    {
        $this->session->forget(self::SESSION_KEY);
    }

    /**
     * Re-reads price, stock and names from the database and drops variants that can no longer be bought.
     * Returns the names of removed items so the page can tell the customer.
     *
     * @return list<string>
     */
    public function refresh(): array
    {
        $items = $this->session->get(self::SESSION_KEY, []);

        if ($items === []) {
            return [];
        }

        $variants = ProductVariant::query()
            ->whereKey(array_keys($items))
            ->whereHas('product', fn ($q) => $q->published())
            ->with('product')
            ->get()
            ->keyBy('id');

        $removed = [];

        foreach ($items as $id => $item) {
            $variant = $variants->get($id);

            if (! $variant || ! $variant->hasStockFor(1)) {
                $removed[] = $item['name'];
                unset($items[$id]);

                continue;
            }

            $items[$id] = [
                ...$item,
                'slug' => $variant->product->slug,
                'name' => $variant->product->name,
                'image' => $variant->product->thumbnail,
                'price' => (float) $variant->price,
                'stock' => $variant->stock,
                'quantity' => $this->clamp($item['quantity'], $variant->stock),
            ];
        }

        $this->session->put(self::SESSION_KEY, $items);

        return $removed;
    }

    /**
     * Line items in the shape CheckoutRequest / OrderService expect.
     *
     * @return list<array{variant_id: int, quantity: int}>
     */
    public function checkoutItems(): array
    {
        return array_map(fn (array $item) => ['variant_id' => $item['variant_id'], 'quantity' => $item['quantity']], $this->items());
    }

    protected function buyableVariant(int $variantId): ?ProductVariant
    {
        return ProductVariant::query()
            ->whereKey($variantId)
            ->whereHas('product', fn ($q) => $q->published())
            ->with('product')
            ->first();
    }

    protected function clamp(int $quantity, ?int $stock): int
    {
        return max(1, min($quantity, $stock ?? self::MAX_QUANTITY, self::MAX_QUANTITY));
    }
}
