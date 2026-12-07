<?php

namespace App\Livewire\Pages;

use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Cart extends Component
{
    public function render(): View
    {
        return view('livewire.pages.cart')
            ->layout('layouts::app', ['seo' => Seo::make('Cart')->noindex()]);
    }
}
