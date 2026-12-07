<?php

namespace Tests\Feature\Storefront;

use App\Livewire\Pages\Offers;
use App\Livewire\Pages\Shop;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ShopPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_shop_page_is_server_rendered_with_seo_tags(): void
    {
        Product::factory()->withVariant(450)->create(['name' => 'Golda Prawn']);
        Product::factory()->draft()->withVariant()->create(['name' => 'Hidden Draft']);

        $this->get('/shop')
            ->assertOk()
            ->assertSee('<title>Shop Fresh Fish, Crab, Prawn &amp; Honey | Mangrove Collection</title>', false)
            ->assertSee('<link rel="canonical" href="'.url('/shop').'">', false)
            ->assertSee('Golda Prawn')
            ->assertDontSee('Hidden Draft')
            ->assertSee('<span class="font-semibold text-foreground">1</span> product', false);
    }

    public function test_filters_are_read_from_the_old_query_parameters(): void
    {
        $honey = Category::factory()->create(['name' => 'Honey', 'slug' => 'honey']);
        $fish = Category::factory()->create(['name' => 'Fish', 'slug' => 'fish']);
        Product::factory()->withVariant(900)->for($honey)->create(['name' => 'Khalisha Honey']);
        Product::factory()->withVariant(300)->for($honey)->create(['name' => 'Mixed Flower Honey']);
        Product::factory()->withVariant(600)->for($fish)->create(['name' => 'Bhetki Fish']);
        Product::factory()->withVariant(100)->create(['name' => 'Sea Salt']);

        $this->get('/shop?category=honey,fish&sort=price_asc')
            ->assertOk()
            ->assertSeeInOrder(['Mixed Flower Honey', 'Bhetki Fish', 'Khalisha Honey'])
            ->assertDontSee('Sea Salt');

        $this->get('/shop?q=khalisha')
            ->assertSee('Results for <strong>“khalisha”</strong>', false)
            ->assertSee('Khalisha Honey')
            ->assertDontSee('Bhetki Fish');

        $this->get('/shop?min_price=250&max_price=650')
            ->assertSee('Mixed Flower Honey')
            ->assertSee('Bhetki Fish')
            ->assertDontSee('Khalisha Honey')
            ->assertDontSee('Sea Salt');

        $this->get('/shop?view=list')->assertSee('flex gap-5 rounded-2xl border bg-card p-3', false);
    }

    public function test_invalid_query_values_are_ignored(): void
    {
        Product::factory()->withVariant()->create(['name' => 'Mud Crab']);

        $this->get('/shop?q=%3Cscript%3Ealert(1)%3C/script%3E&category=bad%20slug!&sort=bogus&min_price=abc')
            ->assertOk()
            ->assertSee('Mud Crab')
            ->assertDontSee('Results for <strong>', false);
    }

    public function test_products_are_paginated_with_twenty_per_page(): void
    {
        Product::factory()->count(21)->withVariant()->create();

        $this->get('/shop')
            ->assertSee('<span class="font-semibold text-foreground">21</span> products', false)
            ->assertSee('aria-label="pagination"', false)
            ->assertSee('href="'.url('/shop?page=2').'"', false);

        $this->get('/shop?page=2')
            ->assertSee('<link rel="canonical" href="'.url('/shop?page=2').'">', false);

        Livewire::test(Shop::class)
            ->assertViewHas('products', fn (array $products) => count($products['data']) === 20)
            ->call('gotoPage', 2)
            ->assertViewHas('products', fn (array $products) => count($products['data']) === 1 && $products['meta']['current_page'] === 2);
    }

    public function test_filter_actions_update_url_state_and_reset_the_page(): void
    {
        $honey = Category::factory()->create(['slug' => 'honey']);
        $fish = Category::factory()->create(['slug' => 'fish']);
        Product::factory()->count(21)->withVariant(500)->for($honey)->create();
        Product::factory()->withVariant(150)->for($fish)->create(['name' => 'Tiny Shrimp']);

        Livewire::withQueryParams(['page' => 2])
            ->test(Shop::class)
            ->call('toggleCategory', 'fish')
            ->assertSet('category', 'fish')
            ->assertSet('paginators.page', 1)
            ->assertSee('Tiny Shrimp')
            ->call('toggleCategory', 'honey')
            ->assertSet('category', 'fish,honey')
            ->call('toggleCategory', 'fish')
            ->assertSet('category', 'honey')
            ->assertDontSee('Tiny Shrimp')
            ->call('clearFilters')
            ->call('applyPrice', '100', '200')
            ->assertSet('minPrice', '100')
            ->assertSet('maxPrice', '200')
            ->assertViewHas('products', fn (array $products) => $products['meta']['total'] === 1)
            ->call('applyPrice', '-5', 'abc')
            ->assertSet('minPrice', '')
            ->assertSet('maxPrice', '')
            ->call('gotoPage', 2)
            ->set('sort', 'price_asc')
            ->assertSet('paginators.page', 1)
            ->assertViewHas('products', fn (array $products) => $products['data'][0]['name'] === 'Tiny Shrimp')
            ->set('view', 'list')
            ->assertSee('flex gap-5 rounded-2xl border bg-card p-3', false);
    }

    public function test_search_can_be_cleared(): void
    {
        Product::factory()->withVariant()->create(['name' => 'Raw Honey']);
        Product::factory()->withVariant()->create(['name' => 'Hilsa']);

        Livewire::withQueryParams(['q' => 'honey'])
            ->test(Shop::class)
            ->assertDontSee('Hilsa')
            ->call('clearSearch')
            ->assertSet('q', '')
            ->assertSee('Hilsa');
    }

    public function test_offers_list_only_featured_or_discounted_products(): void
    {
        Product::factory()->withVariant(500)->create(['name' => 'Featured Crab', 'is_featured' => true]);
        Product::factory()->withVariant(800)->create(['name' => 'Plain Honey']);
        $discounted = Product::factory()->create(['name' => 'Discounted Prawn']);
        ProductVariant::factory()->for($discounted)->create(['price' => 400, 'compare_price' => 500, 'is_default' => true]);
        $sameCompare = Product::factory()->create(['name' => 'Same Price Fish']);
        ProductVariant::factory()->for($sameCompare)->create(['price' => 400, 'compare_price' => 400, 'is_default' => true]);

        $this->get('/offers')
            ->assertOk()
            ->assertSee('<title>Latest Offers &amp; Deals | Mangrove Collection</title>', false)
            ->assertSee('<link rel="canonical" href="'.url('/offers').'">', false)
            ->assertSee('Today&#039;s offers', false)
            ->assertSee('Featured Crab')
            ->assertSee('Discounted Prawn')
            ->assertSee('-20%')
            ->assertDontSee('Plain Honey')
            ->assertDontSee('Same Price Fish');

        Livewire::test(Offers::class)
            ->set('sort', 'name')
            ->assertSeeInOrder(['Discounted Prawn', 'Featured Crab'])
            ->assertDontSee('Plain Honey');

        $this->getJson('/api/v1/products?offers=1')->assertJsonCount(4, 'data');
    }

    public function test_categories_page_lists_active_categories_with_shop_links(): void
    {
        $honey = Category::factory()->create(['name' => 'Sundarban Honey', 'slug' => 'sundarban-honey']);
        Category::factory()->inactive()->create(['name' => 'Old Stock']);
        Product::factory()->count(2)->withVariant()->for($honey)->create();
        Product::factory()->draft()->withVariant()->for($honey)->create();

        $this->get('/categories')
            ->assertOk()
            ->assertSee('<title>Shop by Category | Mangrove Collection</title>', false)
            ->assertSee('<link rel="canonical" href="'.url('/categories').'">', false)
            ->assertSee('Sundarban Honey')
            ->assertSee('2 products')
            ->assertSee('href="'.route('shop', ['category' => 'sundarban-honey']).'"', false)
            ->assertDontSee('Old Stock');
    }

    public function test_categories_page_shows_an_empty_state(): void
    {
        $this->get('/categories')->assertOk()->assertSee('No categories yet');
    }
}
