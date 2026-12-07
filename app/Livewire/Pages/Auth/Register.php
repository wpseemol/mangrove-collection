<?php

namespace App\Livewire\Pages\Auth;

use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Register extends Component
{
    public function render(): View
    {
        return view('livewire.pages.auth.register')
            ->layout('layouts::app', ['seo' => Seo::make('Create account')->noindex()]);
    }
}
