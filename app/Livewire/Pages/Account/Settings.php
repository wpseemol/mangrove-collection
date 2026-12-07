<?php

namespace App\Livewire\Pages\Account;

use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Settings extends Component
{
    public function render(): View
    {
        return view('livewire.pages.account.settings')
            ->layout('layouts::app', ['seo' => Seo::make('Account settings')->noindex()]);
    }
}
