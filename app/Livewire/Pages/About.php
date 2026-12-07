<?php

namespace App\Livewire\Pages;

use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class About extends Component
{
    public function render(): View
    {
        return view('livewire.pages.about')
            ->layout('layouts::app', ['seo' => Seo::make('About')->noindex()]);
    }
}
