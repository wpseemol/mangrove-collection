<?php

namespace App\Livewire\Pages;

use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Categories extends Component
{
    public function render(): View
    {
        return view('livewire.pages.categories')
            ->layout('layouts::app', ['seo' => Seo::make('Categories')->noindex()]);
    }
}
