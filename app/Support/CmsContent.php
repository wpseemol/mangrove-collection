<?php

namespace App\Support;

use App\Http\Resources\PageResource;
use App\Models\Page;
use Illuminate\Support\HtmlString;

/**
 * Dashboard-managed CMS pages (About, Contact, Privacy, Terms). About and Contact keep their copy as typed
 * blocks in `sections`; defaults fill in until saved. Keep the block shapes and defaults in sync with
 * `resources/js/dashboard/lib/about-content.ts` and `contact-content.ts`.
 */
final class CmsContent
{
    public const ABOUT = [
        'hero' => [
            'type' => 'hero',
            'eyebrow' => 'Our story',
            'title' => 'Honest food from the',
            'highlight' => 'heart of the Sundarbans',
            'description' => "We work side by side with the fishermen and honey collectors of the world's largest mangrove forest, bringing their harvest to kitchens across Bangladesh — fresh, natural and fairly paid.",
            'image' => '',
            'primary_label' => 'Shop our products',
            'primary_url' => '/shop',
            'secondary_label' => 'Contact us',
            'secondary_url' => '/contact',
        ],
        'stats' => [
            'type' => 'stats',
            'enabled' => true,
            'items' => [
                ['value' => '100%', 'label' => 'Natural products'],
                ['value' => '64', 'label' => 'Districts delivered'],
                ['value' => '50+', 'label' => 'Local collectors'],
                ['value' => 'Same day', 'label' => 'Catch to cold pack'],
            ],
        ],
        'story' => [
            'type' => 'story',
            'enabled' => true,
            'eyebrow' => 'How it began',
            'title' => 'Born on the edge of the mangrove forest',
            'body' => "Mangrove Collection began with a simple idea: the honest, natural food of the Sundarbans should reach every kitchen in Bangladesh without losing its freshness on the way.\nFor generations, local fishermen and **mouwals** (honey collectors) have harvested the forest by hand. Too often their work passed through many middlemen before it reached a family table — losing freshness, and paying the collectors very little.\nWe buy directly from them, check every batch ourselves and pack it carefully, so you get the real taste of the Sundarbans and the people of the forest get a fair price.",
            'image' => '',
            'quote' => 'We only sell what we would proudly serve to our own families.',
            'quote_author' => 'The Mangrove Collection team',
        ],
        'values' => [
            'type' => 'values',
            'enabled' => true,
            'eyebrow' => 'What we stand for',
            'title' => 'Our promise in every order',
            'subtitle' => 'Four things we never compromise on, from the forest to your door.',
            'items' => [
                ['icon' => 'leaf', 'title' => 'Pure & natural', 'text' => 'No chemicals, no sugar syrup, no shortcuts — exactly as nature made it.'],
                ['icon' => 'heart', 'title' => 'Fair to collectors', 'text' => 'We buy directly and pay fairly, supporting the families who live alongside the forest.'],
                ['icon' => 'shield-check', 'title' => 'Checked by hand', 'text' => 'Every batch is checked for freshness, hygiene and weight before it leaves us.'],
                ['icon' => 'truck', 'title' => 'Delivered with care', 'text' => 'Cold packing and careful handling keep every order fresh all the way to you.'],
            ],
        ],
        'process' => [
            'type' => 'process',
            'enabled' => true,
            'eyebrow' => 'From forest to kitchen',
            'title' => 'How your order reaches you',
            'subtitle' => '',
            'steps' => [
                ['icon' => 'fish', 'title' => 'Collected at the source', 'text' => 'Local fishermen and honey collectors harvest straight from the Sundarbans.'],
                ['icon' => 'sparkles', 'title' => 'Cleaned & sorted', 'text' => 'Products are cleaned, graded and checked by our team the same day.'],
                ['icon' => 'package-check', 'title' => 'Packed fresh', 'text' => 'Fish and seafood are cold-packed; honey is sealed in food-grade jars.'],
                ['icon' => 'truck', 'title' => 'Delivered to your door', 'text' => 'Couriers bring your order to any district in Bangladesh.'],
            ],
        ],
        'milestones' => [
            'type' => 'milestones',
            'enabled' => true,
            'eyebrow' => 'Our journey',
            'title' => 'Milestones along the way',
            'subtitle' => '',
            'items' => [
                ['year' => '2021', 'title' => 'The first harvest', 'text' => 'We started with a few jars of Khalisha honey from collectors we knew personally.'],
                ['year' => '2022', 'title' => 'Fresh fish and crab', 'text' => 'Same-day cold packing let us bring fish, crab and prawn to Khulna and Dhaka.'],
                ['year' => '2024', 'title' => 'Nationwide delivery', 'text' => 'Orders now reach all 64 districts, with cash on delivery and mobile banking.'],
            ],
        ],
        'team' => [
            'type' => 'team',
            'enabled' => false,
            'eyebrow' => 'The people behind it',
            'title' => 'Meet our team',
            'subtitle' => 'A small team from Khulna and the Sundarbans, working with collectors every day.',
            'members' => [],
        ],
        'gallery' => [
            'type' => 'gallery',
            'enabled' => false,
            'eyebrow' => 'Life in the mangroves',
            'title' => 'From the Sundarbans',
            'subtitle' => '',
            'images' => [],
        ],
        'cta' => [
            'type' => 'cta',
            'enabled' => true,
            'title' => 'Taste the Sundarbans at home',
            'description' => 'Fresh fish, crab, prawn and raw honey — delivered anywhere in Bangladesh.',
            'primary_label' => 'Shop now',
            'primary_url' => '/shop',
            'secondary_label' => 'Talk to us',
            'secondary_url' => '/contact',
        ],
    ];

    public const CONTACT = [
        'hero' => [
            'type' => 'hero',
            'eyebrow' => "We're here to help",
            'title' => "Let's talk about",
            'highlight' => 'your order',
            'description' => 'Questions about an order, delivery or which honey or fish to choose? Call, message or email us — a real person from our team will get back to you quickly.',
        ],
        'channels' => [
            'type' => 'channels',
            'enabled' => true,
            'phone_note' => 'Every day, 9am – 9pm',
            'whatsapp_note' => 'Fastest reply, usually within minutes',
            'email_note' => 'We reply within one working day',
            'address_note' => 'Khulna, near the Sundarbans',
        ],
        'form' => [
            'type' => 'form',
            'enabled' => true,
            'eyebrow' => 'Send a message',
            'title' => 'Tell us how we can help',
            'description' => 'Fill in the form and send it straight to our team on WhatsApp or by email.',
            'topics' => ['Order & delivery', 'Product question', 'Bulk or corporate order', 'Feedback', 'Something else'],
            'whatsapp_label' => 'Send on WhatsApp',
            'email_label' => 'Send by email',
            'note' => 'We never share your details with anyone.',
        ],
        'hours' => [
            'type' => 'hours',
            'enabled' => true,
            'title' => 'Opening hours',
            'items' => [
                ['days' => 'Saturday – Thursday', 'hours' => '9:00 am – 9:00 pm'],
                ['days' => 'Friday', 'hours' => '3:00 pm – 9:00 pm'],
            ],
            'note' => 'Orders placed online are accepted 24/7.',
        ],
        'social' => [
            'type' => 'social',
            'enabled' => true,
            'title' => 'Follow the harvest',
            'text' => 'Fresh catches, honey season updates and offers — follow us for the latest from the Sundarbans.',
        ],
        'map' => [
            'type' => 'map',
            'enabled' => false,
            'title' => 'Find us',
            'embed_url' => '',
            'directions_url' => '',
        ],
        'faq' => [
            'type' => 'faq',
            'enabled' => true,
            'eyebrow' => 'Quick answers',
            'title' => 'Frequently asked questions',
            'subtitle' => 'You might find your answer here before you even need to ask.',
            'items' => [
                ['question' => 'How long does delivery take?', 'answer' => 'Inside Dhaka orders usually arrive in **2–3 working days**, and in **3–5 working days** everywhere else in Bangladesh.'],
                ['question' => 'How can I track my order?', 'answer' => 'Use the [order tracking](/track-order) page with your order number and phone number, or see every order in [your account](/account).'],
                ['question' => 'Which payment methods do you accept?', 'answer' => 'Cash on delivery and mobile banking (bKash, Nagad and Rocket). You choose at checkout.'],
                ['question' => 'What if something arrives damaged?', 'answer' => 'Contact us within 24 hours with a photo of the product and we will replace it or refund you.'],
            ],
        ],
    ];

    /** Lists that start empty (team, gallery) have no template item for `merge()`. */
    private const ITEM_TEMPLATES = [
        'members' => ['name' => '', 'role' => '', 'image' => '', 'bio' => ''],
        'images' => ['image' => '', 'caption' => ''],
    ];

    /**
     * A published page in the API shape (see PageResource), or null.
     *
     * @return array<string, mixed>|null
     */
    public static function page(string $slug): ?array
    {
        return once(function () use ($slug) {
            $page = Page::query()->where('slug', $slug)->where('is_published', true)->first();

            return $page ? Resources::one(new PageResource($page)) : null;
        });
    }

    /**
     * @param  list<mixed>|null  $sections
     * @return array<string, array<string, mixed>>
     */
    public static function about(?array $sections): array
    {
        $content = [];

        foreach (self::ABOUT as $key => $defaults) {
            $stored = self::section($sections, $key);
            $block = self::merge($defaults, $stored);

            foreach (self::ITEM_TEMPLATES as $list => $template) {
                if (array_key_exists($list, $block) && is_array($stored[$list] ?? null) && array_is_list($stored[$list])) {
                    $block[$list] = array_map(fn ($item) => self::merge($template, $item), $stored[$list]);
                }
            }

            $content[$key] = $block;
        }

        return $content;
    }

    /**
     * @param  list<mixed>|null  $sections
     * @return array<string, array<string, mixed>>
     */
    public static function contact(?array $sections): array
    {
        $content = [];

        foreach (self::CONTACT as $key => $defaults) {
            $content[$key] = self::merge($defaults, self::section($sections, $key));
        }

        $content['form']['topics'] = array_values(array_filter($content['form']['topics'], fn ($topic) => is_string($topic) && trim($topic) !== ''));

        return $content;
    }

    /**
     * Takes each default key from `$stored` when it has the same type; array items are merged against the first default item.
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
            $value = $stored[$key] ?? null;

            if (is_array($fallback) && array_is_list($fallback)) {
                if (! is_array($value) || ! array_is_list($value)) {
                    continue;
                }

                $template = $fallback[0] ?? null;
                $result[$key] = self::isRecord($template)
                    ? array_values(array_map(fn ($item) => self::merge($template, $item), array_filter($value, self::isRecord(...))))
                    : $value;
            } elseif (array_key_exists($key, $stored) && get_debug_type($value) === get_debug_type($fallback)) {
                $result[$key] = $value;
            }
        }

        return $result;
    }

    /**
     * Items with at least one non-blank text field.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    public static function filled(array $items): array
    {
        return array_values(array_filter($items, fn (array $item) => collect($item)->contains(fn ($value) => is_string($value) && trim($value) !== '')));
    }

    /**
     * Non-empty trimmed lines of a text block.
     *
     * @return list<string>
     */
    public static function paragraphs(string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\n+/', $text) ?: []), fn ($line) => $line !== ''));
    }

    /**
     * One line of plain text with `**bold**` and `[label](/path or https://link)`, as escaped HTML.
     */
    public static function inline(string $text, string $linkClass = '', string $strongClass = ''): HtmlString
    {
        $html = '';
        $last = 0;

        preg_match_all('/\[([^\]\n]+)\]\(([^)\s]+)\)|\*\*([^*\n]+)\*\*/', $text, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL);

        foreach ($matches as $match) {
            [$whole, $offset] = $match[0];
            $label = $match[1][0] ?? null;
            $href = $match[2][0] ?? null;
            $bold = $match[3][0] ?? null;

            $html .= e(substr($text, $last, $offset - $last));

            if ($bold !== null) {
                $html .= '<strong class="'.e($strongClass).'">'.e($bold).'</strong>';
            } elseif (self::isInternal($href)) {
                $html .= '<a href="'.e(url($href)).'" wire:navigate class="'.e($linkClass).'">'.e($label).'</a>';
            } elseif (preg_match('#^https?://[^\s/]+#i', $href) === 1) {
                $html .= '<a href="'.e($href).'" target="_blank" rel="noopener noreferrer" class="'.e($linkClass).'">'.e($label).'</a>';
            } else {
                $html .= e($label);
            }

            $last = $offset + strlen($whole);
        }

        return new HtmlString($html.e(substr($text, $last)));
    }

    /** A Google Maps "Embed a map" link; anything else is not shown in the frame. */
    public static function isMapEmbed(string $url): bool
    {
        return preg_match('#^https://(www\.)?google\.[a-z.]+/maps/embed\?#i', trim($url)) === 1;
    }

    /** Internal site paths (`/shop`) become absolute URLs; other links are kept as they are. */
    public static function href(string $url): string
    {
        return self::isInternal($url) ? url($url) : $url;
    }

    /** A path on this site (`/shop`), as opposed to a full or protocol-relative link. */
    public static function isInternal(string $url): bool
    {
        return str_starts_with($url, '/') && ! str_starts_with($url, '//') && ! str_contains($url, '\\');
    }

    /**
     * @param  list<mixed>|null  $sections
     */
    private static function section(?array $sections, string $type): mixed
    {
        foreach ($sections ?? [] as $section) {
            if (self::isRecord($section) && ($section['type'] ?? null) === $type) {
                return $section;
            }
        }

        return null;
    }

    private static function isRecord(mixed $value): bool
    {
        return is_array($value) && ($value === [] || ! array_is_list($value));
    }
}
