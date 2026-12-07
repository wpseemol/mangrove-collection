<?php

namespace App\Support;

use App\Enums\ProductStatus;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

/**
 * Storefront product and category reads, shared by the JSON API and the Livewire pages.
 * Arrays have the same shape as the API responses (see ProductResource / CategoryResource).
 */
final class Catalog
{
    public const SORTS = ['latest', 'oldest', 'price_asc', 'price_desc', 'popular', 'rating', 'name'];

    /**
     * Published products matching storefront filters. Filters must already be validated.
     * `offers` keeps featured products and products with a variant priced below its compare price.
     *
     * @param  array{q?: ?string, category?: ?string, tag?: ?string, featured?: mixed, offers?: mixed, min_price?: mixed, max_price?: mixed, sort?: ?string}  $filters
     * @return Builder<Product>
     */
    public static function productQuery(array $filters): Builder
    {
        $term = $filters['q'] ?? null;
        $categories = $filters['category'] ?? null;
        $tag = $filters['tag'] ?? null;
        $minPrice = $filters['min_price'] ?? null;
        $maxPrice = $filters['max_price'] ?? null;

        return Product::query()
            ->select('products.*')
            ->withMinPrice()
            ->published()
            ->with(['category', 'variants'])
            ->when(filled($term), fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('name', 'like', Search::like($term))
                ->orWhere('short_description', 'like', Search::like($term))
                ->orWhereHas('category', fn (Builder $q) => $q->where('is_active', true)->where('name', 'like', Search::like($term)))))
            ->when(filled($categories), fn (Builder $q) => $q->whereHas('category', fn (Builder $q) => $q->whereIn('slug', explode(',', $categories))))
            ->when(filled($tag), fn (Builder $q) => $q->whereJsonContains('tags', $tag))
            ->when(filter_var($filters['featured'] ?? false, FILTER_VALIDATE_BOOLEAN), fn (Builder $q) => $q->where('is_featured', true))
            ->when(filter_var($filters['offers'] ?? false, FILTER_VALIDATE_BOOLEAN), fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('is_featured', true)
                ->orWhereHas('variants', fn (Builder $q) => $q->whereColumn('product_variants.compare_price', '>', 'product_variants.price'))))
            ->when(filled($minPrice), fn (Builder $q) => $q->whereHas('variants', fn (Builder $q) => $q->where('price', '>=', (float) $minPrice)))
            ->when(filled($maxPrice), fn (Builder $q) => $q->whereHas('variants', fn (Builder $q) => $q->where('price', '<=', (float) $maxPrice)))
            ->tap(fn (Builder $q) => match ($filters['sort'] ?? 'latest') {
                'oldest' => $q->oldest(),
                'price_asc' => $q->orderBy('min_price'),
                'price_desc' => $q->orderByDesc('min_price'),
                'popular' => $q->orderByDesc('popularity'),
                'rating' => $q->orderByDesc('rating_avg')->orderByDesc('rating_count'),
                'name' => $q->orderBy('name'),
                default => $q->latest(),
            })
            ->orderByDesc('products.id');
    }

    /**
     * @param  array{q?: ?string, category?: ?string, tag?: ?string, featured?: mixed, offers?: mixed, min_price?: mixed, max_price?: mixed, sort?: ?string}  $filters
     * @return array{data: list<array<string, mixed>>, meta: array{current_page: int, last_page: int, per_page: int, total: int, from: ?int, to: ?int}}
     */
    public static function products(array $filters = [], int $perPage = 20, int $page = 1): array
    {
        $paginator = self::productQuery($filters)->paginate($perPage, page: max(1, $page));

        return Resources::paginated(ProductResource::collection($paginator), $paginator);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function product(string $slug): ?array
    {
        $product = Product::query()
            ->published()
            ->where('slug', $slug)
            ->with(['category', 'variants', 'images'])
            ->first();

        return $product ? Resources::one(new ProductResource($product)) : null;
    }

    /**
     * Up to eight popular products from the same category.
     *
     * @return list<array<string, mixed>>
     */
    public static function related(int $productId, ?int $categoryId): array
    {
        $related = Product::query()
            ->published()
            ->with(['category', 'variants'])
            ->where('category_id', $categoryId)
            ->whereKeyNot($productId)
            ->orderByDesc('popularity')
            ->limit(8)
            ->get();

        return Resources::many(ProductResource::collection($related));
    }

    /**
     * Active categories with their published product counts.
     *
     * @return list<array<string, mixed>>
     */
    public static function categories(): array
    {
        return once(fn () => Resources::many(CategoryResource::collection(
            Category::query()
                ->active()
                ->withCount(['products' => fn ($q) => $q->where('status', ProductStatus::Published)])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
        )));
    }

    public static function productUrl(string $slug): string
    {
        return route('product.show', ['slug' => $slug]);
    }

    /**
     * Variant used for "Add to cart" from a product card: the default one, else the first.
     *
     * @param  array<string, mixed>  $product
     * @return array<string, mixed>|null
     */
    public static function defaultVariant(array $product): ?array
    {
        $variants = $product['variants'] ?? [];

        foreach ($variants as $variant) {
            if ($variant['is_default'] ?? false) {
                return $variant;
            }
        }

        return $variants[0] ?? null;
    }

    /**
     * @param  array<string, mixed>  $product
     */
    public static function discountPercent(array $product): ?int
    {
        $price = (float) ($product['price'] ?? 0);
        $compare = (float) ($product['compare_price'] ?? 0);

        if ($price <= 0 || $compare <= $price) {
            return null;
        }

        return (int) round((($compare - $price) / $compare) * 100);
    }

    /**
     * Meta description for a product page (160 characters max).
     *
     * @param  array<string, mixed>  $product
     */
    public static function productDescription(array $product): string
    {
        $text = $product['meta_description']
            ?: $product['short_description']
            ?: Seo::plainText($product['description'] ?? '')
            ?: 'Buy '.$product['name'].' online from '.Seo::SITE_NAME.'. Fresh Sundarbans produce delivered across Bangladesh.';

        return Seo::clip($text, 160);
    }

    /**
     * Absolute URLs of the thumbnail and gallery images, without duplicates.
     *
     * @param  array<string, mixed>  $product
     * @return list<string>
     */
    public static function productImages(array $product): array
    {
        $urls = [$product['thumbnail'] ?? null, ...array_column($product['images'] ?? [], 'url')];

        return array_values(array_map(Seo::absoluteUrl(...), array_unique(array_filter($urls))));
    }

    /**
     * Product + breadcrumb JSON-LD for Google and AI crawlers.
     *
     * @param  array<string, mixed>  $product
     * @return array<string, mixed>
     */
    public static function productJsonLd(array $product): array
    {
        $url = self::productUrl($product['slug']);
        $pictures = self::productImages($product);
        $description = self::productDescription($product);
        $variant = self::defaultVariant($product);
        $price = $variant['price'] ?? $product['price'] ?? null;
        $inStock = $variant['in_stock'] ?? ($product['in_stock'] ?? true) !== false;
        $home = url('/');

        $item = array_filter([
            '@type' => 'Product',
            '@id' => $url.'#product',
            'name' => $product['name'],
            'description' => $description,
            'url' => $url,
            'sku' => ($variant['sku'] ?? null) ?: null,
            'image' => $pictures ?: null,
            'category' => $product['category']['name'] ?? null,
            'brand' => ['@type' => 'Brand', 'name' => Seo::SITE_NAME],
            'keywords' => $product['tags'] ? implode(', ', $product['tags']) : null,
            'additionalProperty' => $product['unit'] ? array_values(array_filter([
                ['@type' => 'PropertyValue', 'name' => 'Unit', 'value' => $product['unit']],
                $product['size'] ? ['@type' => 'PropertyValue', 'name' => 'Size', 'value' => $product['size']] : null,
            ])) : null,
            'video' => ($product['video_url'] ?? null) ? array_filter([
                '@type' => 'VideoObject',
                'name' => $product['name'].' video',
                'description' => $description,
                'contentUrl' => $product['video_url'],
                'embedUrl' => ($product['video_embed_url'] ?? null) ?: $product['video_url'],
                'thumbnailUrl' => $pictures[0] ?? null,
            ]) : null,
            'offers' => $price !== null ? [
                '@type' => 'Offer',
                'url' => $url,
                'price' => $price,
                'priceCurrency' => ($product['currency'] ?? null) ?: 'BDT',
                'availability' => $inStock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                'itemCondition' => 'https://schema.org/NewCondition',
                'seller' => ['@type' => 'Organization', 'name' => Seo::SITE_NAME, 'url' => $home],
            ] : null,
            'aggregateRating' => ($product['rating']['count'] ?? 0) > 0 ? [
                '@type' => 'AggregateRating',
                'ratingValue' => round((float) $product['rating']['average'], 1),
                'reviewCount' => $product['rating']['count'],
                'bestRating' => 5,
                'worstRating' => 1,
            ] : null,
        ], fn ($value) => $value !== null);

        $crumbs = array_values(array_filter([
            ['name' => 'Home', 'item' => $home],
            ['name' => 'Products', 'item' => route('shop')],
            isset($product['category']) ? ['name' => $product['category']['name'], 'item' => route('shop', ['category' => $product['category']['slug']])] : null,
            ['name' => $product['name'], 'item' => $url],
        ]));

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'WebPage',
                    '@id' => $url.'#webpage',
                    'url' => $url,
                    'name' => (($product['meta_title'] ?? null) ?: $product['name']).' | '.Seo::SITE_NAME,
                    'description' => $description,
                    'isPartOf' => ['@id' => $home.'#website'],
                    'about' => ['@id' => $url.'#product'],
                    'inLanguage' => 'en',
                ],
                $item,
                [
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => array_map(fn (array $crumb, int $index) => ['@type' => 'ListItem', 'position' => $index + 1, ...$crumb], $crumbs, array_keys($crumbs)),
                ],
            ],
        ];
    }
}
