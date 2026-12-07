<?php

namespace App\Livewire\Pages;

use App\Support\Catalog;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ProductShow extends Component
{
    #[Locked]
    public string $slug = '';

    /** `?review=1` (links in delivered-order emails) opens the review dialog. */
    #[Locked]
    public bool $reviewRequested = false;

    public function mount(string $slug): void
    {
        $this->slug = $slug;
        $this->reviewRequested = request()->query('review') === '1';

        abort_if($this->product === null, 404);
    }

    /**
     * @return array<string, mixed>|null
     */
    #[Computed]
    public function product(): ?array
    {
        return Catalog::product($this->slug);
    }

    public function render(): View
    {
        $product = $this->product ?? abort(404);
        $images = Catalog::productImages($product);
        $keywords = [
            ...$product['tags'] ?? [],
            ...(isset($product['category']) ? [$product['category']['name']] : []),
            ...array_slice(Seo::SITE_KEYWORDS, 0, 4),
        ];

        $title = ($product['meta_title'] ?? null) ?: $product['name'];

        $seo = Seo::make($title, Catalog::productDescription($product))
            ->absoluteTitle(str_ends_with($title, Seo::SITE_NAME))
            ->path(route('product.show', ['slug' => $product['slug']], false))
            ->image($images[0] ?? null)
            ->keywords($keywords)
            ->jsonLd(Catalog::productJsonLd($product));

        return view('livewire.pages.product-show', [
            'product' => $product,
            'related' => array_slice(Catalog::related($product['id'], $product['category']['id'] ?? null), 0, 5),
        ])->layout('layouts::app', ['seo' => $seo]);
    }
}
