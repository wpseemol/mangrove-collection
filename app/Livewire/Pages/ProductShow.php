<?php

namespace App\Livewire\Pages;

use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class ProductShow extends Component
{
    public string $slug = '';

    public function mount(string $slug): void
    {
        $this->slug = $slug;
    }

    public function render(): View
    {
        return view('livewire.pages.product-show')
            ->layout('layouts::app', ['seo' => Seo::make('Product')->noindex()]);
    }
}
