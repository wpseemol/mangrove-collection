<?php

namespace App\Livewire\Pages\Account;

use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Overview extends Component
{
    public function render(): View
    {
        return view('livewire.pages.account.overview')
            ->layout('layouts::app', ['seo' => Seo::make('My account')->noindex()]);
    }
}
