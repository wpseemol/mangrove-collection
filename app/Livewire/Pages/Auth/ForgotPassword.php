<?php

namespace App\Livewire\Pages\Auth;

use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class ForgotPassword extends Component
{
    public function render(): View
    {
        return view('livewire.pages.auth.forgot-password')
            ->layout('layouts::app', ['seo' => Seo::make('Forgot password')->noindex()]);
    }
}
