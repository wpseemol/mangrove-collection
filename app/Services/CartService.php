<?php

namespace App\Services;

use App\Models\ProductVariant;
use Illuminate\Contracts\Session\Session;

/**
 * The shopping cart, kept in the visitor's session (guests and signed-in customers alike).
 *
 * Each item: variant_id, product_id, slug, name, variant_title, image, price, stock, quantity.
 * Selected variant ids in `cart.selected` decide which lines go to checkout.
 */
class CartService
{
    public const SESSION_KEY = 'cart.items';

    public const SESSION_SELECTED_KEY = 'cart.selected';

    /** Applied storefront coupon code shared between the cart page and checkout. */
    public const SESSION_COUPON_KEY = 'cart.coupon';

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
     * Selected variant ids still present in the cart.
     * Missing selection key (legacy carts) means every line is selected.
     *
     * @return list<int>
     */
    public function selectedIds(): array
    {
        $itemIds = array_column($this->items(), 'variant_id');

        if (! $this->session->has(self::SESSION_SELECTED_KEY)) {
            return $itemIds;
        }

        $selected = array_map('intval', $this->session->get(self::SESSION_SELECTED_KEY, []));

        return array_values(array_intersect($selected, $itemIds));
    }

    public function isSelected(int $variantId): bool
    {
        return in_array($variantId, $this->selectedIds(), true);
    }

    /**
     * @param  list<int>  $ids
     */
    public function setSelected(array $ids): void
    {
        $itemIds = array_column($this->items(), 'variant_id');
        $selected = array_values(array_unique(array_map('intval', array_intersect($ids, $itemIds))));

        $this->session->put(self::SESSION_SELECTED_KEY, $selected);
    }

    public function toggleSelected(int $variantId): void
    {
        if (! collect($this->items())->contains('variant_id', $variantId)) {
            return;
        }

        $selected = $this->selectedIds();

        if (in_array($variantId, $selected, true)) {
            $this->setSelected(array_values(array_diff($selected, [$variantId])));

            return;
        }

        $selected[] = $variantId;
        $this->setSelected($selected);
    }

    public function selectAll(): void
    {
        $this->setSelected(array_column($this->items(), 'variant_id'));
    }

    public function deselectAll(): void
    {
        $this->setSelected([]);
    }

    /**
     * @return list<array{variant_id: int, product_id: int, slug: string, name: string, variant_title: ?string, image: ?string, price: float, stock: ?int, quantity: int}>
     */
    public function selectedItems(): array
    {
        $selected = array_flip($this->selectedIds());

        return array_values(array_filter(
            $this->items(),
            fn (array $item) => isset($selected[$item['variant_id']]),
        ));
    }

    public function selectedCount(): int
    {
        return array_sum(array_column($this->selectedItems(), 'quantity'));
    }

    public function selectedSubtotal(): float
    {
        return array_sum(array_map(
            fn (array $item) => $item['price'] * $item['quantity'],
            $this->selectedItems(),
        ));
    }

    public function hasSelectedItems(): bool
    {
        return $this->selectedItems() !== [];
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
        $this->ensureSelected($variant->id);

        return $items[$variant->id];
    }

    public function setQuantity(int $variantId, int $quantity): void
    {
        $items = $this->session->get(self::SESSION_KEY, []);

        if (! isset($items[$variantId])) {
            return;
        }

        // Always re-read catalog price/stock so UI tweaks cannot stick a fake unit price.
        $variant = $this->buyableVariant($variantId);

        if (! $variant || ! $variant->hasStockFor(1)) {
            unset($items[$variantId]);
            $this->session->put(self::SESSION_KEY, $items);
            $this->pruneSelection();

            return;
        }

        $product = $variant->product;

        $items[$variantId] = [
            ...$items[$variantId],
            'slug' => $product->slug,
            'name' => $product->name,
            'image' => $product->thumbnail,
            'price' => (float) $variant->price,
            'stock' => $variant->stock,
            'quantity' => $this->clamp($quantity, $variant->stock),
        ];

        $this->session->put(self::SESSION_KEY, $items);
    }

    public function remove(int $variantId): void
    {
        $items = $this->session->get(self::SESSION_KEY, []);
        unset($items[$variantId]);
        $this->session->put(self::SESSION_KEY, $items);
        $this->pruneSelection();
    }

    public function clear(): void
    {
        $this->session->forget(self::SESSION_KEY);
        $this->session->forget(self::SESSION_SELECTED_KEY);
    }

    /**
     * Removes only the currently selected lines after a successful checkout.
     * Any leftover lines are selected so the customer can check out again easily.
     */
    public function removeSelected(): void
    {
        $selected = array_flip($this->selectedIds());
        $items = $this->session->get(self::SESSION_KEY, []);

        foreach (array_keys($selected) as $variantId) {
            unset($items[$variantId]);
        }

        $this->session->put(self::SESSION_KEY, $items);

        if ($items === []) {
            $this->session->forget(self::SESSION_SELECTED_KEY);

            return;
        }

        $this->selectAll();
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
            $this->session->forget(self::SESSION_SELECTED_KEY);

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
        $this->pruneSelection();

        return $removed;
    }

    /**
     * Line items in the shape CheckoutRequest / OrderService expect (selected lines only).
     *
     * @return list<array{variant_id: int, quantity: int}>
     */
    public function checkoutItems(): array
    {
        return array_map(
            fn (array $item) => ['variant_id' => $item['variant_id'], 'quantity' => $item['quantity']],
            $this->selectedItems(),
        );
    }

    /**
     * Marks a variant selected, initializing the selection key when missing.
     */
    protected function ensureSelected(int $variantId): void
    {
        if (! $this->session->has(self::SESSION_SELECTED_KEY)) {
            $this->selectAll();

            return;
        }

        $selected = $this->selectedIds();

        if (! in_array($variantId, $selected, true)) {
            $selected[] = $variantId;
            $this->setSelected($selected);
        }
    }

    protected function pruneSelection(): void
    {
        if (! $this->session->has(self::SESSION_SELECTED_KEY)) {
            return;
        }

        $this->setSelected($this->session->get(self::SESSION_SELECTED_KEY, []));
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
