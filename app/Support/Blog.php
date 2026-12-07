<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Blog helpers for Blade (port of `frontend/src/lib/blog.ts` and the blog pages' SEO helpers).
 * Post arrays have the API shape (see BlogPostResource).
 */
final class Blog
{
    public const PER_PAGE = 12;

    public static function postUrl(string $slug): string
    {
        return route('blog.show', ['slug' => $slug]);
    }

    public static function categoryUrl(string $slug): string
    {
        return route('blog.category', ['slug' => $slug]);
    }

    public static function tagUrl(string $tag): string
    {
        return route('blog', ['tag' => $tag]);
    }

    /** `7 December 2026` */
    public static function date(?string $value): string
    {
        return filled($value) ? Carbon::parse($value)->timezone(config('app.timezone'))->format('j F Y') : '';
    }

    /** `3d ago`, `just now`... */
    public static function timeAgo(?string $value): string
    {
        $seconds = max(1, (int) round(now()->getTimestamp() - Carbon::parse($value)->getTimestamp()));

        foreach ([[31_536_000, 'y'], [2_592_000, 'mo'], [604_800, 'w'], [86_400, 'd'], [3_600, 'h'], [60, 'm']] as [$size, $unit]) {
            if ($seconds >= $size) {
                return intdiv($seconds, $size).$unit.' ago';
            }
        }

        return 'just now';
    }

    /**
     * Gives the post body's `<h2>` headings ids so the table of contents can link to them.
     *
     * @return array{html: string, headings: list<array{id: string, text: string}>}
     */
    public static function withHeadingIds(string $html): array
    {
        $headings = [];
        $used = [];

        $out = preg_replace_callback('/<h2\b([^>]*)>([\s\S]*?)<\/h2>/i', function (array $match) use (&$headings, &$used) {
            [$whole, $attrs, $inner] = $match;
            $text = Seo::plainText($inner);

            if (preg_match('/\bid=/i', $attrs) === 1 || $text === '') {
                return $whole;
            }

            $id = substr(trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($text)), '-'), 0, 60) ?: 'section';
            for ($n = 2; isset($used[$id]); $n++) {
                $id = preg_replace('/-\d+$/', '', $id).'-'.$n;
            }

            $used[$id] = true;
            $headings[] = ['id' => $id, 'text' => $text];

            return '<h2'.$attrs.' id="'.$id.'">'.$inner.'</h2>';
        }, $html) ?? $html;

        return ['html' => $out, 'headings' => $headings];
    }

    /**
     * Splits the post body at the `<figure data-video data-src>` placeholders the editor stores in place
     * of players. The HTML between them was checked against the API's allowlist when it was saved.
     *
     * @return list<array{html: string}|array{video: array{kind: string, src: string, title?: string}}>
     */
    public static function contentParts(string $html): array
    {
        $html = preg_replace('/<img\b/i', '<img loading="lazy" decoding="async"', $html) ?? $html;
        $parts = [];
        $last = 0;

        preg_match_all('/<figure\b([^>]*)>\s*<\/figure>/i', $html, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        foreach ($matches as $match) {
            [$whole, $offset] = $match[0];

            if ($offset > $last) {
                $parts[] = ['html' => substr($html, $last, $offset - $last)];
            }

            if (preg_match('/\bdata-src="([^"]*)"/', $match[1][0], $src) === 1
                && ($source = BlogVideo::source(html_entity_decode($src[1], ENT_QUOTES | ENT_HTML5, 'UTF-8')))) {
                $parts[] = ['video' => $source];
            }

            $last = $offset + strlen($whole);
        }

        if ($last < strlen($html)) {
            $parts[] = ['html' => substr($html, $last)];
        }

        return $parts;
    }

    /**
     * Gallery items that can be shown: images and videos from a supported source.
     *
     * @param  list<array<string, mixed>>  $media
     * @return list<array<string, mixed>>
     */
    public static function galleryItems(array $media): array
    {
        $items = [];

        foreach ($media as $item) {
            $source = BlogVideo::source((string) $item['url']);

            if ($item['type'] === 'image' || $source) {
                $items[] = [...$item, 'source' => $source];
            }
        }

        return $items;
    }

    /**
     * Meta description of a post (160 characters max).
     *
     * @param  array<string, mixed>  $post
     */
    public static function description(array $post): string
    {
        return Seo::clip(
            ($post['meta_description'] ?? null)
                ?: ($post['excerpt'] ?? null)
                ?: Seo::plainText($post['content'] ?? '')
                ?: $post['title'].' — '.Seo::SITE_NAME.' blog.',
            160,
        );
    }

    /**
     * The cover image, else the first gallery photo.
     *
     * @param  array<string, mixed>  $post
     */
    public static function cover(array $post): ?string
    {
        if (filled($post['cover_image'] ?? null)) {
            return $post['cover_image'];
        }

        foreach ($post['media'] ?? [] as $item) {
            if ($item['type'] === 'image') {
                return $item['url'];
            }
        }

        return null;
    }

    /**
     * BlogPosting + breadcrumb JSON-LD.
     *
     * @param  array<string, mixed>  $post
     * @return array<string, mixed>
     */
    public static function postJsonLd(array $post): array
    {
        $url = self::postUrl($post['slug']);
        $category = $post['category'] ?? null;
        $author = $post['author'] ?? null;
        $text = Seo::plainText($post['content'] ?? '');

        $posting = array_filter([
            '@type' => 'BlogPosting',
            'headline' => $post['title'],
            'description' => self::description($post),
            'url' => $url,
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
            'image' => [Seo::absoluteUrl(self::cover($post) ?: Seo::OG_IMAGE)],
            'datePublished' => $post['published_at'] ?? null,
            'dateModified' => $post['updated_at'] ?? null,
            'author' => $author ? ['@type' => 'Person', 'name' => $author['name']] : null,
            'publisher' => ['@type' => 'Organization', 'name' => Seo::SITE_NAME, 'logo' => ['@type' => 'ImageObject', 'url' => asset('assets/logo.png')]],
            'keywords' => $post['tags'] ? implode(', ', $post['tags']) : null,
            'articleSection' => $category['name'] ?? null,
            'wordCount' => $text === '' ? 0 : count(preg_split('/\s+/', $text) ?: []),
            'inLanguage' => 'en',
        ], fn ($value) => $value !== null);

        $crumbs = array_values(array_filter([
            ['name' => 'Home', 'item' => url('/')],
            ['name' => 'Blog', 'item' => route('blog')],
            $category ? ['name' => $category['name'], 'item' => self::categoryUrl($category['slug'])] : null,
            ['name' => $post['title'], 'item' => $url],
        ]));

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                $posting,
                [
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => array_map(
                        fn (array $crumb, int $index) => ['@type' => 'ListItem', 'position' => $index + 1, ...$crumb],
                        $crumbs,
                        array_keys($crumbs),
                    ),
                ],
            ],
        ];
    }

    /**
     * CollectionPage (with the listed posts) + breadcrumb JSON-LD for a blog listing.
     *
     * @param  list<array<string, mixed>>  $posts
     * @param  list<array{name: string, url: string}>  $crumbs
     * @return array<string, mixed>
     */
    public static function listingJsonLd(string $name, string $description, string $url, array $posts, array $crumbs): array
    {
        $crumbs = [['name' => 'Home', 'url' => url('/')], ...$crumbs];

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'CollectionPage',
                    'name' => $name,
                    'description' => $description,
                    'url' => $url,
                    'isPartOf' => ['@type' => 'Blog', 'name' => Seo::SITE_NAME.' Blog', 'url' => route('blog')],
                    'mainEntity' => [
                        '@type' => 'ItemList',
                        'itemListElement' => array_map(
                            fn (array $post, int $index) => ['@type' => 'ListItem', 'position' => $index + 1, 'url' => self::postUrl($post['slug']), 'name' => $post['title']],
                            $posts,
                            array_keys($posts),
                        ),
                    ],
                ],
                [
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => array_map(
                        fn (array $crumb, int $index) => ['@type' => 'ListItem', 'position' => $index + 1, 'name' => $crumb['name'], 'item' => $crumb['url']],
                        $crumbs,
                        array_keys($crumbs),
                    ),
                ],
            ],
        ];
    }

    /**
     * Listing URL with the current filters plus `$changes` (defaults are left out of the query string).
     *
     * @param  array{q?: ?string, tag?: ?string, sort: string, page: int}  $filters
     * @param  array{q?: ?string, tag?: ?string, sort?: string, page?: int}  $changes
     */
    public static function listingUrl(string $basePath, array $filters, array $changes = []): string
    {
        $next = [...$filters, ...$changes];
        $query = http_build_query(array_filter([
            'q' => $next['q'] ?? null,
            'tag' => $next['tag'] ?? null,
            'sort' => ($next['sort'] ?? 'latest') === 'popular' ? 'popular' : null,
            'page' => ($next['page'] ?? 1) > 1 ? $next['page'] : null,
        ]), '', '&', PHP_QUERY_RFC3986);

        return $query !== '' ? $basePath.'?'.$query : $basePath;
    }

    /**
     * First, last and neighbouring page numbers, with `…` for skipped ranges.
     *
     * @return list<int|string>
     */
    public static function pageWindow(int $current, int $last): array
    {
        $pages = array_values(array_unique(array_filter([1, $last, $current - 1, $current, $current + 1], fn ($p) => $p >= 1 && $p <= $last)));
        sort($pages);
        $window = [];

        foreach ($pages as $index => $page) {
            if ($index > 0 && $page - $pages[$index - 1] > 1) {
                $window[] = '…';
            }
            $window[] = $page;
        }

        return $window;
    }
}
