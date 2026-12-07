<?php

namespace App\Livewire\Pages\Account;

use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Orders extends Component
{
    public function render(): View
    {
        return view('livewire.pages.account.orders')
            ->layout('layouts::app', ['seo' => Seo::make('My orders')->noindex()]);
    }
}
