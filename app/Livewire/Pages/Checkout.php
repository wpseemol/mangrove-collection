<?php

namespace App\Livewire\Pages;

use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Checkout extends Component
{
    public function render(): View
    {
        return view('livewire.pages.checkout')
            ->layout('layouts::app', ['seo' => Seo::make('Checkout')->noindex()]);
    }
}
