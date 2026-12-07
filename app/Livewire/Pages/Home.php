<?php

namespace App\Livewire\Pages;

use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Home extends Component
{
    public function render(): View
    {
        return view('livewire.pages.home')
            ->layout('layouts::app', ['seo' => Seo::make('Home')->noindex()]);
    }
}
