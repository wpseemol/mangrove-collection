<?php

namespace App\Livewire;

use App\Http\Resources\ProductResource;
use App\Support\Catalog;
use App\Support\Resources;
use Illuminate\Contracts\View\View;
use Illuminate\Support\HtmlString;
use Livewire\Component;

/**
 * Header product search with a suggestions panel (categories, trending/matching products,
 * popular searches). Typing, keyboard navigation and recent searches live in Alpine
 * (`resources/js/storefront/search-box.js`); this component renders the panel for the
 * debounced `query`.
 */
class SearchBox extends Component
{
    public const MIN_CHARS = 2;

    public const PRODUCT_LIMIT = 8;

    /** Candidates sent to the browser; it shows the first six that aren't recent searches. */
    public const POPULAR_CANDIDATES = 12;

    /** Debounced search term; empty while fewer than {@see self::MIN_CHARS} characters are typed. */
    public string $query = '';

    /** The panel has been opened at least once, so its data is worth loading. */
    public bool $opened = false;

    public function updatedQuery(): void
    {
        $this->query = mb_substr(trim($this->query), 0, 100);
    }

    public function render(): View
    {
        $searching = mb_strlen($this->query) >= self::MIN_CHARS;
        $categories = [];
        $products = [];
        $popular = [];
        $total = null;

        if ($this->opened) {
            $allCategories = Catalog::categories();
            $trending = Resources::many(ProductResource::collection(
                Catalog::productQuery(['sort' => 'popular'])->limit(self::PRODUCT_LIMIT)->get()
            ));

            // Tags of best sellers make good one-tap searches; category names fill in when products have none.
            $popular = array_slice(array_values(array_unique([
                ...array_merge(...array_map(fn (array $product) => array_values(array_filter($product['tags'] ?? [], 'is_string')), $trending)),
                ...array_column($allCategories, 'name'),
            ])), 0, self::POPULAR_CANDIDATES);

            if ($searching) {
                $categories = array_values(array_filter($allCategories, fn (array $category) => mb_stripos($category['name'], $this->query) !== false));
                $paginator = Catalog::productQuery(['q' => $this->query])->paginate(self::PRODUCT_LIMIT, page: 1);
                $products = Resources::many(ProductResource::collection($paginator->getCollection()));
                $total = $paginator->total();
            } else {
                $categories = $allCategories;
                $products = $trending;
            }
        }

        return view('livewire.search-box', [
            'searching' => $searching,
            'highlight' => $searching ? $this->query : '',
            'categories' => $categories,
            'products' => $products,
            'popular' => $popular,
            'total' => $total,
        ]);
    }

    /** Wraps the parts of `$text` that match `$query` (case-insensitive) in a highlight. */
    public static function highlight(?string $text, string $query): HtmlString
    {
        $text = (string) $text;

        if ($query === '') {
            return new HtmlString(e($text));
        }

        $parts = preg_split('/('.preg_quote($query, '/').')/iu', $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$text];

        return new HtmlString(implode('', array_map(
            fn (string $part) => mb_strtolower($part) === mb_strtolower($query)
                ? '<mark class="rounded-sm bg-primary/15 font-semibold text-primary">'.e($part).'</mark>'
                : e($part),
            $parts,
        )));
    }

    /** A short piece of the description around the match, for products found by their description. */
    public static function snippet(?string $text, string $query): ?string
    {
        if (blank($text) || $query === '') {
            return null;
        }

        $at = mb_stripos($text, $query);

        if ($at === false) {
            return null;
        }

        $start = max(0, $at - 20);
        $end = min(mb_strlen($text), $at + mb_strlen($query) + 36);

        return ($start > 0 ? '…' : '').trim(mb_substr($text, $start, $end - $start)).($end < mb_strlen($text) ? '…' : '');
    }
}
