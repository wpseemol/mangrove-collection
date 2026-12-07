<?php

namespace App\Livewire\Pages\Blog\Concerns;

use App\Http\Resources\BlogCategoryResource;
use App\Http\Resources\BlogPostResource;
use App\Rules\SafeText;
use App\Services\BlogService;
use App\Support\Blog;
use App\Support\Resources;
use App\Support\Seo;
use Livewire\Attributes\Url;

/**
 * Search, tag, sort and page state of a blog listing. Every filter is a real link
 * (navigated with `wire:navigate`), so crawlers see the same pages visitors do.
 */
trait ListsPosts
{
    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $tag = '';

    #[Url(except: 'latest')]
    public string $sort = 'latest';

    #[Url(except: '')]
    public string $page = '';

    /**
     * Query values cleaned the way the old storefront did (bad values fall back to the defaults).
     *
     * @return array{q: ?string, tag: ?string, sort: string, page: int}
     */
    protected function filters(): array
    {
        $clean = function (string $value, int $max): ?string {
            $value = mb_substr(trim($value), 0, $max);

            return $value === '' || SafeText::isUnsafe($value) ? null : $value;
        };

        $page = ctype_digit($this->page) ? (int) $this->page : 1;

        return [
            'q' => $clean($this->q, 100),
            'tag' => $clean($this->tag, 50),
            'sort' => $this->sort === 'popular' ? 'popular' : 'latest',
            'page' => $page > 1 && $page < 1000 ? $page : 1,
        ];
    }

    /**
     * @param  array{q: ?string, tag: ?string, sort: string, page: int}  $filters
     */
    protected function isThinListing(array $filters): bool
    {
        return $filters['q'] !== null || $filters['tag'] !== null || $filters['sort'] !== 'latest';
    }

    /**
     * View data shared by the blog index and category pages.
     *
     * @param  list<array<string, mixed>>  $categories
     * @param  array<string, mixed>|null  $activeCategory
     * @return array<string, mixed>
     */
    protected function listing(string $basePath, array $categories, ?array $activeCategory = null, bool $withFeatured = false): array
    {
        $blog = app(BlogService::class);
        $filters = $this->filters();
        $thin = $this->isThinListing($filters);

        $paginator = $blog->posts([...$filters, 'category' => $activeCategory['slug'] ?? null], Blog::PER_PAGE, $filters['page']);
        $posts = Resources::paginated(BlogPostResource::collection($paginator), $paginator);

        $featured = null;
        if ($withFeatured && ! $thin && $filters['page'] === 1) {
            $featuredPost = $blog->posts(['featured' => true], 1, 1)->first();
            $featured = $featuredPost ? Resources::one(new BlogPostResource($featuredPost)) : null;
        }

        return [
            'basePath' => $basePath,
            'filters' => $filters,
            'filtered' => $thin,
            'categories' => $categories,
            'activeCategory' => $activeCategory,
            'posts' => $posts,
            'featured' => $featured,
        ];
    }

    /**
     * Active blog categories with post counts.
     *
     * @return list<array<string, mixed>>
     */
    protected function blogCategories(): array
    {
        return Resources::many(BlogCategoryResource::collection(app(BlogService::class)->categories()));
    }

    /**
     * Canonical URL for page 1 and later pages; search, tag and "most read" views are kept out of the index.
     *
     * @param  array{q: ?string, tag: ?string, sort: string, page: int}  $filters
     */
    protected function listingSeo(Seo $seo, string $basePath, array $filters): Seo
    {
        if ($this->isThinListing($filters)) {
            return $seo->noindex();
        }

        return $seo->path(Blog::listingUrl($basePath, $filters));
    }
}
