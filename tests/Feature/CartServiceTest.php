<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_add_selects_the_variant_by_default(): void
    {
        $variant = Product::factory()->withVariant(100, 5)->create()->variants->first();
        $cart = app(CartService::class);

        $cart->add($variant->id, 2);

        $this->assertSame([$variant->id], $cart->selectedIds());
        $this->assertTrue($cart->isSelected($variant->id));
        $this->assertSame([
            ['variant_id' => $variant->id, 'quantity' => 2],
        ], $cart->checkoutItems());
        $this->assertSame(200.0, $cart->selectedSubtotal());
    }

    public function test_legacy_carts_without_a_selection_key_treat_every_line_as_selected(): void
    {
        $first = Product::factory()->withVariant(100, 5)->create()->variants->first();
        $second = Product::factory()->withVariant(50, 5)->create()->variants->first();
        $cart = app(CartService::class);

        $cart->add($first->id);
        $cart->add($second->id);
        session()->forget(CartService::SESSION_SELECTED_KEY);

        $this->assertSame([$first->id, $second->id], $cart->selectedIds());
        $this->assertCount(2, $cart->checkoutItems());
    }

    public function test_toggle_and_select_all_change_checkout_items(): void
    {
        $first = Product::factory()->withVariant(100, 5)->create()->variants->first();
        $second = Product::factory()->withVariant(50, 5)->create()->variants->first();
        $cart = app(CartService::class);

        $cart->add($first->id);
        $cart->add($second->id);
        $cart->toggleSelected($second->id);

        $this->assertSame([$first->id], $cart->selectedIds());
        $this->assertSame([
            ['variant_id' => $first->id, 'quantity' => 1],
        ], $cart->checkoutItems());
        $this->assertSame(100.0, $cart->selectedSubtotal());
        $this->assertSame(150.0, $cart->subtotal());

        $cart->deselectAll();
        $this->assertSame([], $cart->checkoutItems());
        $this->assertFalse($cart->hasSelectedItems());

        $cart->selectAll();
        $this->assertCount(2, $cart->checkoutItems());
    }

    public function test_remove_selected_leaves_unselected_lines(): void
    {
        $keep = Product::factory()->withVariant(80, 5)->create(['name' => 'Keep Me'])->variants->first();
        $buy = Product::factory()->withVariant(120, 5)->create(['name' => 'Buy Me'])->variants->first();
        $cart = app(CartService::class);

        $cart->add($keep->id);
        $cart->add($buy->id);
        $cart->toggleSelected($keep->id);
        $cart->removeSelected();

        $this->assertCount(1, $cart->items());
        $this->assertSame($keep->id, $cart->items()[0]['variant_id']);
        $this->assertSame([$keep->id], $cart->selectedIds());
    }

    public function test_remove_and_clear_prune_selection(): void
    {
        $variant = Product::factory()->withVariant(100, 5)->create()->variants->first();
        $cart = app(CartService::class);

        $cart->add($variant->id);
        $cart->remove($variant->id);

        $this->assertSame([], $cart->selectedIds());
        $this->assertSame([], session(CartService::SESSION_SELECTED_KEY));

        $cart->add($variant->id);
        $cart->clear();

        $this->assertFalse(session()->has(CartService::SESSION_SELECTED_KEY));
        $this->assertTrue($cart->isEmpty());
    }
}
