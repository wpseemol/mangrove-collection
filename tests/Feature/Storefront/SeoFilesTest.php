<?php

namespace Tests\Feature\Storefront;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoFilesTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_lists_fixed_pages_and_public_catalogue_and_blog_urls(): void
    {
        $honey = Category::factory()->create(['slug' => 'honey']);
        Category::factory()->create(['slug' => 'retired', 'is_active' => false]);
        $product = Product::factory()->withVariant()->for($honey)->create(['slug' => 'khalisha-honey']);
        Product::factory()->draft()->withVariant()->create(['slug' => 'secret-draft']);

        $blogCategory = BlogCategory::query()->create(['name' => 'Recipes', 'slug' => 'recipes', 'is_active' => true]);
        $author = User::factory()->create();
        BlogPost::query()->create(['author_id' => $author->id, 'blog_category_id' => $blogCategory->id, 'title' => 'Hilsa curry', 'slug' => 'hilsa-curry', 'status' => 'published', 'published_at' => now()->subDay()]);
        BlogPost::query()->create(['author_id' => $author->id, 'title' => 'Unpublished', 'slug' => 'unpublished', 'status' => 'draft']);

        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $urls = collect();
        foreach (simplexml_load_string($response->getContent())->url as $url) {
            $urls[(string) $url->loc] = $url;
        }

        foreach (['home', 'shop', 'categories', 'offers', 'blog', 'about', 'contact', 'track-order', 'privacy', 'terms'] as $route) {
            $this->assertTrue($urls->has(route($route)), "Missing {$route}");
        }

        $this->assertTrue($urls->has(route('shop', ['category' => 'honey'])));
        $this->assertTrue($urls->has(route('product.show', 'khalisha-honey')));
        $this->assertTrue($urls->has(route('blog.category', 'recipes')));
        $this->assertTrue($urls->has(route('blog.show', 'hilsa-curry')));
        $this->assertSame($product->updated_at->toAtomString(), (string) $urls[route('product.show', 'khalisha-honey')]->lastmod);

        $this->assertFalse($urls->has(route('shop', ['category' => 'retired'])));
        $this->assertFalse($urls->has(route('product.show', 'secret-draft')));
        $this->assertFalse($urls->has(route('blog.show', 'unpublished')));
    }

    public function test_robots_blocks_private_areas_and_points_to_the_sitemap(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee("User-Agent: *\nAllow: /\n", false)
            ->assertSee("Disallow: /account\n", false)
            ->assertSee("Disallow: /checkout\n", false)
            ->assertSee("Disallow: /dashboard\n", false)
            ->assertDontSee('Disallow: /login')
            ->assertSee('Sitemap: '.route('sitemap'), false);
    }

    public function test_manifest_describes_the_installable_storefront(): void
    {
        $this->get('/manifest.webmanifest')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json')
            ->assertJson([
                'name' => 'Mangrove Collection',
                'short_name' => 'Mangrove',
                'start_url' => '/',
                'display' => 'standalone',
                'theme_color' => '#062b20',
                'icons' => [['src' => asset('assets/logo.png'), 'sizes' => '256x256', 'type' => 'image/png']],
            ]);
    }
}
