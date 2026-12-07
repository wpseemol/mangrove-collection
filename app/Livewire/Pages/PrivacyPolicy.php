<?php

namespace App\Livewire\Pages;

use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class PrivacyPolicy extends Component
{
    public function render(): View
    {
        return view('livewire.pages.privacy-policy')
            ->layout('layouts::app', ['seo' => Seo::make('Privacy policy')->noindex()]);
    }
}
