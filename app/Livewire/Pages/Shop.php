<?php

namespace App\Livewire\Pages;

use App\Rules\SafeText;
use App\Support\Catalog;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Product listing with category / price filters, sorting, grid or list view and pagination.
 * Filter state lives in the query string under the same names the Next.js storefront used.
 */
class Shop extends Component
{
    use WithPagination;

    public const PER_PAGE = 20;

    public const VISIBLE_CATEGORIES = 6;

    public const SORT_OPTIONS = [
        'latest' => 'Newest first',
        'popular' => 'Most popular',
        'rating' => 'Top rated',
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
        'name' => 'Name: A to Z',
    ];

    #[Url(except: '')]
    public string $q = '';

    /** Comma-separated category slugs. */
    #[Url(except: '')]
    public string $category = '';

    #[Url(as: 'min_price', except: '')]
    public string $minPrice = '';

    #[Url(as: 'max_price', except: '')]
    public string $maxPrice = '';

    #[Url(except: 'latest')]
    public string $sort = 'latest';

    #[Url(except: 'grid')]
    public string $view = 'grid';

    public function toggleCategory(string $slug): void
    {
        $selected = $this->selectedCategories();

        $this->category = implode(',', in_array($slug, $selected, true)
            ? array_diff($selected, [$slug])
            : [...$selected, $slug]);

        $this->resetPage();
    }

    public function applyPrice(mixed $min = '', mixed $max = ''): void
    {
        $this->minPrice = $this->priceInput($min);
        $this->maxPrice = $this->priceInput($max);

        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->category = '';
        $this->minPrice = '';
        $this->maxPrice = '';

        $this->resetPage();
    }

    public function clearSearch(): void
    {
        $this->q = '';

        $this->resetPage();
    }

    public function updatedSort(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $products = Catalog::products($this->filters(), self::PER_PAGE, $this->getPage());

        return view('livewire.pages.shop', [
            'title' => $this->title(),
            'description' => $this->description(),
            'products' => $products,
            'categories' => Catalog::categories(),
            'selectedCategories' => $this->selectedCategories(),
            'searchTerm' => $this->searchTerm(),
            'layout' => $this->view === 'list' ? 'list' : 'grid',
            'hasFilters' => $this->selectedCategories() !== [] || $this->minPrice !== '' || $this->maxPrice !== '',
        ])->layout('layouts::app', ['seo' => $this->seo()]);
    }

    protected function title(): string
    {
        return 'Shop';
    }

    protected function description(): string
    {
        return 'Fresh fish, crab, prawn and pure honey — straight from the Sundarbans.';
    }

    /**
     * Filters every listing on this page starts from (the offers page narrows it down).
     *
     * @return array<string, mixed>
     */
    protected function baseFilters(): array
    {
        return [];
    }

    protected function seo(): Seo
    {
        return Seo::make(
            'Shop Fresh Fish, Crab, Prawn & Honey',
            'Browse the full Mangrove Collection range: Sundarbans seawater fish, mud crab, golda prawn and raw mangrove honey. Order online with home delivery across Bangladesh.',
        )->path($this->canonicalPath('/shop'));
    }

    /** Filtered views share the listing's canonical URL; only the page number is kept. */
    protected function canonicalPath(string $path): string
    {
        $page = $this->getPage();

        return $page > 1 ? $path.'?page='.$page : $path;
    }

    /**
     * URL state sanitised the same way `GET /api/v1/products` validates it.
     *
     * @return array<string, mixed>
     */
    protected function filters(): array
    {
        return [
            ...$this->baseFilters(),
            'q' => $this->searchTerm(),
            'category' => implode(',', $this->selectedCategories()) ?: null,
            'min_price' => $this->priceInput($this->minPrice) ?: null,
            'max_price' => $this->priceInput($this->maxPrice) ?: null,
            'sort' => in_array($this->sort, Catalog::SORTS, true) ? $this->sort : 'latest',
        ];
    }

    protected function searchTerm(): ?string
    {
        $term = mb_substr(trim($this->q), 0, 100);

        return $term === '' || SafeText::isUnsafe($term) ? null : $term;
    }

    /**
     * @return list<string>
     */
    protected function selectedCategories(): array
    {
        return array_values(array_unique(array_filter(
            explode(',', mb_substr($this->category, 0, 255)),
            fn (string $slug) => preg_match('/^[A-Za-z0-9_\-]+$/', $slug) === 1,
        )));
    }

    protected function priceInput(mixed $value): string
    {
        return is_numeric($value) && (float) $value >= 0 ? (string) $value : '';
    }
}
