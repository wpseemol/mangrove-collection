<?php

namespace App\Support;

/**
 * Head metadata for one storefront page: title, description, canonical URL,
 * Open Graph / Twitter tags, robots and JSON-LD. Rendered by the app layout.
 */
final class Seo
{
    public const SITE_NAME = 'Mangrove Collection';

    public const SITE_TITLE = 'Mangrove Collection — Fresh Sundarbans Fish, Crab, Prawn & Pure Honey';

    public const SITE_DESCRIPTION = 'Buy fresh Sundarbans fish, mud crab, golda prawn and pure raw mangrove honey online in Bangladesh. Sourced directly from local collectors and delivered to all 64 districts.';

    public const SITE_KEYWORDS = [
        'Mangrove Collection',
        'Sundarbans honey',
        'raw mangrove honey',
        'Khalisha honey',
        'Sundarban fish',
        'fresh hilsa',
        'mud crab',
        'golda prawn',
        'online fish shop Bangladesh',
        'buy honey online Bangladesh',
    ];

    public const OG_IMAGE = '/assets/og-image.jpg';

    public ?string $path = null;

    public bool $noindex = false;

    public bool $absoluteTitle = false;

    public ?string $image = null;

    /** @var list<string> */
    public array $keywords = [];

    /** @var array{publishedTime?: ?string, modifiedTime?: ?string, authors?: list<string>, section?: ?string, tags?: list<string>}|null */
    public ?array $article = null;

    /** @var list<array<string, mixed>> */
    public array $jsonLd = [];

    public function __construct(public string $title, public string $description) {}

    public static function make(string $title, string $description = self::SITE_DESCRIPTION): self
    {
        return new self($title, $description);
    }

    public static function home(): self
    {
        return self::make(self::SITE_TITLE)->path('/')->absoluteTitle();
    }

    /** Canonical path, e.g. `/shop`. Omit for pages whose content depends on the query string. */
    public function path(string $path): self
    {
        $this->path = $path;

        return $this;
    }

    /** Private or thin pages (account, cart, checkout...): kept out of search results, links still followed. */
    public function noindex(bool $noindex = true): self
    {
        $this->noindex = $noindex;

        return $this;
    }

    /** Use the title as is, without the " | Mangrove Collection" suffix. */
    public function absoluteTitle(bool $absolute = true): self
    {
        $this->absoluteTitle = $absolute;

        return $this;
    }

    /** Share image (absolute or site-relative); defaults to the site's OG image. */
    public function image(?string $image): self
    {
        $this->image = $image ?: null;

        return $this;
    }

    /** @param  list<string>  $keywords */
    public function keywords(array $keywords): self
    {
        $this->keywords = array_values(array_unique(array_filter($keywords)));

        return $this;
    }

    /** @param  array{publishedTime?: ?string, modifiedTime?: ?string, authors?: list<string>, section?: ?string, tags?: list<string>}  $article */
    public function article(array $article): self
    {
        $this->article = $article;

        return $this;
    }

    /** @param  array<string, mixed>  $data */
    public function jsonLd(array $data): self
    {
        $this->jsonLd[] = $data;

        return $this;
    }

    public function fullTitle(): string
    {
        return $this->absoluteTitle ? $this->title : $this->title.' | '.self::SITE_NAME;
    }

    public function canonical(): ?string
    {
        return $this->path !== null ? self::absoluteUrl($this->path) : null;
    }

    public function shareImage(): string
    {
        return self::absoluteUrl($this->image ?? self::OG_IMAGE);
    }

    public static function absoluteUrl(string $path): string
    {
        return preg_match('#^https?://#i', $path) ? $path : url($path);
    }

    /** Shortens text to `$max` characters on a word boundary. */
    public static function clip(string $text, int $max): string
    {
        $text = trim(preg_replace('/\s+/', ' ', $text) ?? '');

        if (mb_strlen($text) <= $max) {
            return $text;
        }

        return rtrim((string) preg_replace('/\s+\S*$/u', '', mb_substr($text, 0, $max - 1))).'…';
    }

    /** Plain text from dashboard HTML (descriptions, CMS blocks). */
    public static function plainText(?string $html): string
    {
        $text = html_entity_decode(strip_tags(str_replace('<', ' <', (string) $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }

    /** JSON for a `<script type="application/ld+json">`, with `<` escaped so text can't close the tag. */
    public static function encodeJsonLd(mixed $data): string
    {
        return str_replace('<', '\u003c', (string) json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
