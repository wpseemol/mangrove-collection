<?php

namespace App\Livewire\Pages;

use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Terms extends Component
{
    public function render(): View
    {
        return view('livewire.pages.terms')
            ->layout('layouts::app', ['seo' => Seo::make('Terms')->noindex()]);
    }
}
