<?php

namespace App\Support;

use App\Http\Resources\BannerResource;
use App\Models\Banner;
use App\Models\Page;

/**
 * Home page copy, stored as typed blocks in the `sections` of the dashboard-managed `home` page
 * (port of `frontend/src/lib/home-content.ts`). Keep the block shapes and defaults in sync with
 * `resources/js/dashboard/lib/home-content.ts`.
 */
final class HomeContent
{
    public const ICONS = ['leaf', 'shield-check', 'truck', 'wallet', 'fish', 'package-check', 'heart', 'star', 'clock', 'sparkles', 'award', 'phone'];

    private const LINK_TOKEN = '/\[([^\]\n]+)\]\(([^)\s]+)\)|\*\*([^*\n]+)\*\*/u';

    /**
     * Saved copy merged over the defaults, one block per key of {@see self::defaults()}.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function get(): array
    {
        return once(function (): array {
            $sections = Page::query()->where('slug', 'home')->where('is_published', true)->value('sections');
            $sections = is_string($sections) ? json_decode($sections, true) : $sections;
            $sections = is_array($sections) ? $sections : [];

            $content = [];

            foreach (self::defaults() as $key => $defaults) {
                $stored = collect($sections)->first(fn (mixed $section) => is_array($section) && ($section['type'] ?? null) === $key);
                $content[$key] = self::merge($defaults, $stored);
            }

            return $content;
        });
    }

    /**
     * Active banners in display order (same list as `GET /api/v1/banners`).
     *
     * @return list<array<string, mixed>>
     */
    public static function banners(): array
    {
        return once(fn (): array => Resources::many(BannerResource::collection(
            Banner::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()
        )));
    }

    /**
     * Takes each default key from `$stored` when it has the same type; list items are merged against the first default item.
     *
     * @param  array<string, mixed>  $defaults
     * @return array<string, mixed>
     */
    public static function merge(array $defaults, mixed $stored): array
    {
        if (! self::isRecord($stored)) {
            return $defaults;
        }

        $result = $defaults;

        foreach ($defaults as $key => $fallback) {
            if (! array_key_exists($key, $stored)) {
                continue;
            }

            $value = $stored[$key];

            if (is_array($fallback) && array_is_list($fallback)) {
                if (! is_array($value) || ! array_is_list($value)) {
                    continue;
                }

                $template = $fallback[0] ?? null;
                $result[$key] = self::isRecord($template)
                    ? array_values(array_map(fn (array $item) => self::merge($template, $item), array_filter($value, self::isRecord(...))))
                    : $value;
            } elseif (self::sameType($fallback, $value)) {
                $result[$key] = $value;
            }
        }

        return $result;
    }

    /** Saved numbers come from free-form JSON, so keep them to whole numbers in range. */
    public static function clamp(mixed $value, int $min, int $max, int $fallback): int
    {
        if ((! is_int($value) && ! is_float($value)) || ! is_finite((float) $value)) {
            return $fallback;
        }

        return (int) min($max, max($min, round($value)));
    }

    /**
     * Non-empty, trimmed lines of a plain-text block.
     *
     * @return list<string>
     */
    public static function paragraphs(string $text): array
    {
        return array_values(array_filter(array_map(trim(...), preg_split('/\n+/', $text) ?: []), fn (string $line) => $line !== ''));
    }

    /**
     * Slider/grid settings of a product row; out-of-range numbers fall back to the defaults.
     *
     * @param  array<string, mixed>  $section
     * @return array{limit: int, rows: int, delay_seconds: int, slider: bool}
     */
    public static function productRowSettings(array $section, string $key): array
    {
        $fallback = self::defaults()[$key];

        return [
            'limit' => self::clamp($section['limit'] ?? null, 1, 60, $fallback['limit']),
            'rows' => self::clamp($section['rows'] ?? null, 1, 4, $fallback['rows']),
            'delay_seconds' => self::clamp($section['autoplay_seconds'] ?? null, 0, 30, $fallback['autoplay_seconds']),
            'slider' => ($section['layout'] ?? null) !== 'grid',
        ];
    }

    /** Same-site path such as `/shop?sort=latest` (gets `wire:navigate`). */
    public static function isSitePath(?string $href): bool
    {
        return is_string($href) && str_starts_with($href, '/') && ! str_starts_with($href, '//') && ! str_contains($href, '\\');
    }

    /**
     * One line of card text as HTML: `**bold**` and `[label](/path or https://link)`, everything else escaped.
     * Links to anything other than a site path or an http(s) URL keep only their label.
     */
    public static function richLine(string $line, ?string $linkClass = null, ?string $strongClass = null): string
    {
        preg_match_all(self::LINK_TOKEN, $line, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL);

        $html = '';
        $last = 0;

        foreach ($matches as $match) {
            [$whole, $offset] = $match[0];
            $label = $match[1][0] ?? null;
            $href = $match[2][0] ?? null;
            $bold = $match[3][0] ?? null;

            $html .= e(substr($line, $last, $offset - $last));

            if ($bold !== null) {
                $html .= '<strong'.self::classAttribute($strongClass).'>'.e($bold).'</strong>';
            } elseif (self::isSitePath($href)) {
                $html .= '<a href="'.e($href).'" wire:navigate'.self::classAttribute($linkClass).'>'.e($label).'</a>';
            } elseif (preg_match('#^https?://[^\s/]+#i', (string) $href)) {
                $html .= '<a href="'.e($href).'" target="_blank" rel="noopener noreferrer"'.self::classAttribute($linkClass).'>'.e($label).'</a>';
            } else {
                $html .= e($label);
            }

            $last = $offset + strlen($whole);
        }

        return $html.e(substr($line, $last));
    }

    /**
     * Default copy for every home block, used until it is edited from the dashboard.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function defaults(): array
    {
        return [
            'hero' => [
                'type' => 'hero',
                'mode' => 'slider',
                'eyebrow' => 'From the heart of the Sundarbans',
                'title' => 'Fresh from the mangrove,',
                'highlight' => 'delivered to your door.',
                'description' => 'Fish, crab, prawn and pure honey collected directly from the Sundarbans — carefully packed and delivered all over Bangladesh.',
                'primary_label' => 'Shop now',
                'primary_url' => '/shop',
                'secondary_label' => 'Browse categories',
                'secondary_url' => '/categories',
                'image' => '',
                'autoplay_seconds' => 5,
                'show_side_cards' => true,
                'promos' => [
                    ['eyebrow' => 'Just landed', 'title' => 'New arrivals', 'link_label' => 'Shop now', 'link_url' => '/shop?sort=latest'],
                    ['eyebrow' => 'Limited time', 'title' => "Today's offers", 'link_label' => 'Shop now', 'link_url' => '/offers'],
                ],
            ],
            'trust' => [
                'type' => 'trust',
                'enabled' => true,
                'items' => [
                    ['icon' => 'leaf', 'title' => 'Directly sourced', 'text' => 'Collected from the Sundarbans'],
                    ['icon' => 'shield-check', 'title' => 'Carefully checked', 'text' => 'Fresh, natural & hygienic packing'],
                    ['icon' => 'truck', 'title' => 'Nationwide delivery', 'text' => 'Home delivery all over Bangladesh'],
                    ['icon' => 'wallet', 'title' => 'Easy payment', 'text' => 'Cash on delivery & mobile banking'],
                ],
            ],
            'categories' => [
                'type' => 'categories',
                'enabled' => true,
                'eyebrow' => 'Shop by category',
                'title' => 'Explore our collection',
                'subtitle' => 'Hand-picked produce from the Sundarbans, sorted for you.',
                'link_label' => 'All categories',
                'limit' => 12,
            ],
            'popular' => [
                'type' => 'popular',
                'enabled' => true,
                'eyebrow' => 'Best sellers',
                'title' => 'Popular right now',
                'subtitle' => "Our customers' favourites from the Sundarbans.",
                'link_label' => 'View all',
                'layout' => 'slider',
                'limit' => 10,
                'rows' => 1,
                'autoplay_seconds' => 4,
            ],
            'latest' => [
                'type' => 'latest',
                'enabled' => true,
                'eyebrow' => 'Fresh in',
                'title' => 'New arrivals',
                'subtitle' => 'The latest catch and harvest, just added to the store.',
                'link_label' => 'View all',
                'layout' => 'slider',
                'limit' => 20,
                'rows' => 2,
                'autoplay_seconds' => 5,
            ],
            'promise' => [
                'type' => 'promise',
                'enabled' => true,
                'eyebrow' => 'Our promise',
                'title' => 'From the heart of the Sundarbans to your kitchen.',
                'description' => 'Mangrove Collection sources directly from the Sundarbans, so you get honest, fresh and natural products without the middlemen.',
                'primary_label' => 'Read our story',
                'primary_url' => '/about',
                'secondary_label' => 'Contact us',
                'secondary_url' => '/contact',
                'steps' => [
                    ['icon' => 'fish', 'title' => 'Collected at the source', 'text' => 'Local collectors gather fish, crab, prawn and honey straight from the Sundarbans.'],
                    ['icon' => 'leaf', 'title' => 'Kept natural', 'text' => 'No shortcuts — products are cleaned, sorted and kept as close to nature as possible.'],
                    ['icon' => 'package-check', 'title' => 'Packed & delivered', 'text' => 'Carefully packed and sent to your door anywhere in Bangladesh.'],
                ],
            ],
            'story' => [
                'type' => 'story',
                'enabled' => true,
                'eyebrow' => 'Our story',
                'title' => 'Born on the edge of the Sundarbans',
                'body' => "Mangrove Collection began with a simple idea: the honest, natural food of the Sundarbans should reach every kitchen in Bangladesh without losing its freshness on the way.\nWe work side by side with local fishermen and honey collectors, paying them fairly and bringing their harvest straight to you.",
                'image' => '',
                'button_label' => 'Read our full story',
                'button_url' => '/about',
                'stats' => [
                    ['value' => '100%', 'label' => 'Natural products'],
                    ['value' => '64', 'label' => 'Districts delivered'],
                    ['value' => 'Direct', 'label' => 'From local collectors'],
                ],
            ],
            'info' => [
                'type' => 'info',
                'enabled' => true,
                'eyebrow' => 'Why Mangrove Collection',
                'title' => 'Natural food from the Sundarbans, delivered with care',
                'subtitle' => 'Everything you need to know about where our products come from and how we get them to you.',
                'visible_count' => 6,
                'read_more_label' => 'Read more',
                'read_less_label' => 'Show less',
                'items' => [
                    [
                        'title' => "Bangladesh's Sundarbans food store",
                        'body' => 'Mangrove Collection brings the natural harvest of the Sundarbans straight to your kitchen. From [raw mangrove honey](/shop?category=honey) to [fresh seawater fish](/shop?category=seawater-fish), every product is sourced directly from local collectors and fishermen — **no middlemen, no shortcuts**.',
                    ],
                    [
                        'title' => 'Pure, raw Sundarbans honey',
                        'body' => 'Our **Khalisha** and **Goran** flower honey is gathered by traditional honey collectors deep in the mangrove forest. It is raw, unprocessed and never mixed with sugar syrup — exactly as nature made it. [Shop honey](/shop?category=honey).',
                    ],
                    [
                        'title' => 'Fresh fish, crab and prawn',
                        'body' => 'Hilsa, bhetki, pomfret, parshe, mud crab and golda prawn are landed, cleaned and packed the same day. Careful cold packing keeps every order fresh until it reaches your door. Browse the [latest catch](/shop?sort=latest).',
                    ],
                    [
                        'title' => 'Delivery to all 64 districts',
                        'body' => 'We deliver to Dhaka, Chattogram, Khulna, Sylhet and every other district in Bangladesh. Pay with **cash on delivery** or mobile banking, and follow your parcel on the [order tracking](/track-order) page.',
                    ],
                    [
                        'title' => 'Quality you can trust',
                        'body' => "Every batch is checked for freshness, hygiene and weight before it leaves us. If anything isn't right, our team will put it right — just [contact us](/contact).",
                    ],
                    [
                        'title' => 'Fair to the people of the forest',
                        'body' => 'Buying from us supports the fishermen and honey collectors who live alongside the Sundarbans. We pay fairly and source responsibly, so the forest can keep feeding Bangladesh for generations. [Read our story](/about).',
                    ],
                    [
                        'title' => 'Weekly offers and seasonal specials',
                        'body' => "From the first honey of the season to festival-time fish, we run fresh deals every week. See what's on today in our [offers](/offers), or subscribe below to hear about them first.",
                    ],
                    [
                        'title' => 'Simple, secure checkout',
                        'body' => 'Add products to your cart, choose a delivery method and place your order in a few taps. You can [create an account](/register) to save addresses and see your order history.',
                    ],
                    [
                        'title' => 'Here to help, every day',
                        'body' => 'Not sure which honey or fish is right for you? Our team is happy to advise on taste, size and storage. Browse [all categories](/categories) or reach us any time from the [contact page](/contact).',
                    ],
                ],
            ],
            'newsletter' => [
                'type' => 'newsletter',
                'enabled' => true,
                'title' => 'Subscribe to our newsletter',
                'subtitle' => 'Be the first to hear about fresh arrivals, seasonal honey harvests and subscriber-only offers.',
                'placeholder' => 'Enter your email address',
                'button_label' => 'Subscribe',
                'success_message' => 'Thanks for subscribing! Watch your inbox for fresh arrivals and offers.',
                'note' => 'No spam, ever. Unsubscribe at any time.',
            ],
        ];
    }

    /** @phpstan-assert-if-true array<string, mixed> $value */
    private static function isRecord(mixed $value): bool
    {
        return is_array($value) && ($value === [] || ! array_is_list($value));
    }

    private static function sameType(mixed $fallback, mixed $value): bool
    {
        $numeric = fn (mixed $item) => is_int($item) || is_float($item);

        return $numeric($fallback) ? $numeric($value) : get_debug_type($fallback) === get_debug_type($value);
    }

    private static function classAttribute(?string $class): string
    {
        return filled($class) ? ' class="'.e($class).'"' : '';
    }
}
