<?php

namespace Tests\Feature\Storefront;

use App\Enums\BannerType;
use App\Livewire\Pages\Home;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Support\HomeContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_is_server_rendered_with_default_copy_and_seo_tags(): void
    {
        $honey = Category::factory()->create(['name' => 'Sundarbans Honey', 'slug' => 'honey']);
        Product::factory()->withVariant(900)->for($honey)->create(['name' => 'Khalisha Honey', 'popularity' => 50]);
        Product::factory()->withVariant(300)->create(['name' => 'Golda Prawn']);
        Product::factory()->draft()->withVariant()->create(['name' => 'Hidden Draft']);

        $this->get('/')
            ->assertOk()
            ->assertSee('<title>Mangrove Collection — Fresh Sundarbans Fish, Crab, Prawn &amp; Pure Honey</title>', false)
            ->assertSee('<link rel="canonical" href="'.url('/').'">', false)
            ->assertSee('Sundarbans honey, raw mangrove honey', false)
            ->assertSee('Fresh from the mangrove,')
            ->assertSee('Directly sourced')
            ->assertSee('Explore our collection')
            ->assertSee('href="'.route('shop', ['category' => 'honey']).'"', false)
            ->assertSee('1 product')
            ->assertSeeInOrder(['Popular right now', 'Khalisha Honey', 'New arrivals', 'Golda Prawn'])
            ->assertDontSee('Hidden Draft')
            ->assertSee('From the heart of the Sundarbans to your kitchen.')
            ->assertSee('Born on the edge of the Sundarbans')
            ->assertSee('<a href="/shop?category=honey" wire:navigate class="font-medium', false)
            ->assertSee('<strong class="font-semibold text-white">no middlemen, no shortcuts</strong>', false);
    }

    public function test_hero_shows_active_banners_and_falls_back_to_promo_cards(): void
    {
        Banner::query()->create(['type' => BannerType::Slide, 'title' => 'Winter honey harvest', 'image' => 'https://cdn.test/slide.jpg', 'link_url' => '/shop?category=honey', 'link_enabled' => true, 'is_active' => true]);
        Banner::query()->create(['type' => BannerType::Slide, 'title' => 'Retired slide', 'image' => 'https://cdn.test/old.jpg', 'is_active' => false]);
        Banner::query()->create(['type' => BannerType::RightTop, 'title' => 'Mud crab week', 'image' => 'https://cdn.test/crab.jpg', 'is_active' => true]);

        Livewire::test(Home::class)
            ->assertSee('x-data="carousel(', false)
            ->assertSee('Winter honey harvest')
            ->assertSee('https://cdn.test/slide.jpg')
            ->assertSee('<a href="/shop?category=honey" wire:navigate', false)
            ->assertDontSee('Retired slide')
            ->assertSee('Mud crab week')
            ->assertSee('Today&#039;s offers', false)
            ->assertDontSee('Fresh from the mangrove,');
    }

    public function test_saved_home_sections_override_the_defaults(): void
    {
        Product::factory()->withVariant()->create(['name' => 'Golda Prawn']);
        Page::query()->create(['slug' => 'home', 'title' => 'Home', 'is_published' => true, 'sections' => [
            ['type' => 'hero', 'mode' => 'static', 'title' => 'Honey season is here', 'highlight' => 7],
            ['type' => 'categories', 'enabled' => false],
            ['type' => 'popular', 'layout' => 'grid', 'limit' => 'lots'],
            ['type' => 'latest', 'enabled' => false],
            ['type' => 'info', 'items' => [['title' => 'Safe <b>text</b>', 'body' => 'See [our offers](/offers) or [this](javascript:alert(1)).'], 'not a card']],
        ]]);

        Livewire::test(Home::class)
            ->assertSee('Honey season is here')
            ->assertSee('delivered to your door.')
            ->assertDontSee('Explore our collection')
            ->assertSee('Popular right now')
            ->assertDontSee('x-data="productSlider(', false)
            ->assertDontSee('The latest catch and harvest')
            ->assertSee('Safe &lt;b&gt;text&lt;/b&gt;', false)
            ->assertSee('<a href="/offers" wire:navigate', false)
            ->assertDontSee('javascript:alert', false)
            ->assertDontSee('Bangladesh&#039;s Sundarbans food store', false);
    }

    public function test_product_row_settings_fall_back_when_out_of_range(): void
    {
        $this->assertSame(
            ['limit' => 60, 'rows' => 2, 'delay_seconds' => 0, 'slider' => true],
            HomeContent::productRowSettings(['limit' => 500, 'rows' => 'two', 'autoplay_seconds' => -3, 'layout' => 'slider'], 'latest'),
        );
    }
}
