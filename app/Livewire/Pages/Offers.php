<?php

namespace App\Livewire\Pages;

use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Offers extends Component
{
    public function render(): View
    {
        return view('livewire.pages.offers')
            ->layout('layouts::app', ['seo' => Seo::make('Offers')->noindex()]);
    }
}
