<?php

namespace App\Livewire\Pages;

use App\Support\Catalog;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Categories extends Component
{
    public function render(): View
    {
        return view('livewire.pages.categories', ['categories' => Catalog::categories()])
            ->layout('layouts::app', ['seo' => Seo::make(
                'Shop by Category',
                'Explore every Mangrove Collection category — raw mangrove honey, seawater fish, crab, prawn and more — all sourced directly from the Sundarbans.',
            )->path('/categories')]);
    }
}
