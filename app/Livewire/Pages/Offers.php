<?php

namespace App\Livewire\Pages;

use App\Support\Seo;

/**
 * The shop listing narrowed down to featured and discounted products.
 */
class Offers extends Shop
{
    protected function title(): string
    {
        return "Today's offers";
    }

    protected function description(): string
    {
        return 'Featured products and special prices, hand-picked for you.';
    }

    protected function baseFilters(): array
    {
        return ['offers' => true];
    }

    protected function seo(): Seo
    {
        return Seo::make(
            'Latest Offers & Deals',
            "Today's offers on fresh Sundarbans fish, crab, prawn and pure honey. Save on featured products with home delivery all over Bangladesh.",
        )->path($this->canonicalPath('/offers'));
    }
}
