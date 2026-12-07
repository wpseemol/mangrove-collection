<?php

namespace App\Livewire\Pages\Account;

use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Addresses extends Component
{
    public function render(): View
    {
        return view('livewire.pages.account.addresses')
            ->layout('layouts::app', ['seo' => Seo::make('Addresses')->noindex()]);
    }
}
