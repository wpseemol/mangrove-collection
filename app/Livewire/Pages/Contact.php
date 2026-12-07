<?php

namespace App\Livewire\Pages;

use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Contact extends Component
{
    public function render(): View
    {
        return view('livewire.pages.contact')
            ->layout('layouts::app', ['seo' => Seo::make('Contact')->noindex()]);
    }
}
