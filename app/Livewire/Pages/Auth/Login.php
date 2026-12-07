<?php

namespace App\Livewire\Pages\Auth;

use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Login extends Component
{
    public function render(): View
    {
        return view('livewire.pages.auth.login')
            ->layout('layouts::app', ['seo' => Seo::make('Sign in')->noindex()]);
    }
}
