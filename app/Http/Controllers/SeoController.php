<?php

namespace App\Http\Controllers;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Product;
use App\Support\Blog;
use App\Support\Catalog;
use App\Support\Seo;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * sitemap.xml, robots.txt and the web app manifest.
 */
class SeoController extends Controller
{
    /**
     * Fixed pages: route name => [change frequency, priority].
     */
    private const PAGES = [
        'home' => ['daily', 1.0],
        'shop' => ['daily', 0.9],
        'categories' => ['weekly', 0.8],
        'offers' => ['daily', 0.8],
        'blog' => ['daily', 0.7],
        'about' => ['monthly', 0.6],
        'contact' => ['monthly', 0.5],
        'track-order' => ['yearly', 0.3],
        'privacy' => ['yearly', 0.2],
        'terms' => ['yearly', 0.2],
    ];

    /**
     * Private pages; login and password pages stay crawlable so search engines can see their `noindex` tag.
     */
    private const DISALLOW = ['/account', '/checkout', '/order-success', '/cart', '/dashboard', '/api/'];

    public function sitemap(): Response
    {
        $entries = [];

        foreach (self::PAGES as $route => [$frequency, $priority]) {
            $entries[] = $this->entry(route($route), null, $frequency, $priority);
        }

        Category::query()->active()->orderBy('sort_order')->orderBy('name')->get(['slug', 'updated_at'])
            ->each(function (Category $category) use (&$entries) {
                $entries[] = $this->entry(route('shop', ['category' => $category->slug]), $category->updated_at, 'weekly', 0.7);
            });

        Product::query()->published()->latest()->orderByDesc('id')->get(['slug', 'updated_at'])
            ->each(function (Product $product) use (&$entries) {
                $entries[] = $this->entry(Catalog::productUrl($product->slug), $product->updated_at, 'weekly', 0.8);
            });

        BlogCategory::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['slug', 'updated_at'])
            ->each(function (BlogCategory $category) use (&$entries) {
                $entries[] = $this->entry(Blog::categoryUrl($category->slug), $category->updated_at, 'weekly', 0.5);
            });

        BlogPost::query()->published()->orderByDesc('published_at')->orderByDesc('id')->get(['slug', 'updated_at'])
            ->each(function (BlogPost $post) use (&$entries) {
                $entries[] = $this->entry(Blog::postUrl($post->slug), $post->updated_at, 'monthly', 0.6);
            });

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n"
            .implode("\n", $entries)."\n"
            .'</urlset>'."\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = [
            'User-Agent: *',
            'Allow: /',
            ...array_map(fn (string $path) => 'Disallow: '.$path, self::DISALLOW),
            '',
            'Host: '.url('/'),
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function manifest(): JsonResponse
    {
        return response()->json([
            'name' => Seo::SITE_NAME,
            'short_name' => 'Mangrove',
            'description' => Seo::SITE_DESCRIPTION,
            'start_url' => '/',
            'display' => 'standalone',
            'background_color' => '#f6f5f0',
            'theme_color' => '#062b20',
            'lang' => 'en',
            'categories' => ['shopping', 'food'],
            'icons' => [['src' => asset('assets/logo.png'), 'sizes' => '256x256', 'type' => 'image/png']],
        ], 200, ['Content-Type' => 'application/manifest+json'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private function entry(string $url, ?CarbonInterface $lastModified, string $frequency, float $priority): string
    {
        return '<url>'
            .'<loc>'.htmlspecialchars($url, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</loc>'
            .($lastModified ? '<lastmod>'.$lastModified->toAtomString().'</lastmod>' : '')
            .'<changefreq>'.$frequency.'</changefreq>'
            .'<priority>'.$priority.'</priority>'
            .'</url>';
    }
}
