<?php

namespace App\Livewire\Pages;

use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class OrderSuccess extends Component
{
    public function render(): View
    {
        return view('livewire.pages.order-success')
            ->layout('layouts::app', ['seo' => Seo::make('Order placed')->noindex()]);
    }
}
