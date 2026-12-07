<?php

namespace App\Livewire\Pages;

use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Shop extends Component
{
    public function render(): View
    {
        return view('livewire.pages.shop')
            ->layout('layouts::app', ['seo' => Seo::make('Shop')->noindex()]);
    }
}
