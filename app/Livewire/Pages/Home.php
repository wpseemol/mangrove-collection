<?php

namespace App\Livewire\Pages;

use App\Support\Catalog;
use App\Support\HomeContent;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Home extends Component
{
    public function render(): View
    {
        $content = HomeContent::get();

        return view('livewire.pages.home', [
            'content' => $content,
            'banners' => HomeContent::banners(),
            'categories' => $content['categories']['enabled']
                ? array_slice(Catalog::categories(), 0, HomeContent::clamp($content['categories']['limit'], 1, 24, 12))
                : [],
            'popular' => $this->productRow($content, 'popular', 'popular'),
            'latest' => $this->productRow($content, 'latest', 'latest'),
        ])->layout('layouts::app', ['seo' => Seo::home()]);
    }

    /**
     * Products and slider settings for the "popular" or "latest" row.
     *
     * @param  array<string, array<string, mixed>>  $content
     * @return array{section: array<string, mixed>, products: list<array<string, mixed>>, limit: int, rows: int, delay_seconds: int, slider: bool, sort: string}
     */
    private function productRow(array $content, string $key, string $sort): array
    {
        $section = $content[$key];
        $settings = HomeContent::productRowSettings($section, $key);

        return [
            'section' => $section,
            'products' => $section['enabled'] ? Catalog::products(['sort' => $sort], $settings['limit'])['data'] : [],
            'sort' => $sort,
            ...$settings,
        ];
    }
}
