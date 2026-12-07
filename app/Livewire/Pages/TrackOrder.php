<?php

namespace App\Livewire\Pages;

use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class TrackOrder extends Component
{
    public function render(): View
    {
        return view('livewire.pages.track-order')
            ->layout('layouts::app', ['seo' => Seo::make('Track order')->noindex()]);
    }
}
