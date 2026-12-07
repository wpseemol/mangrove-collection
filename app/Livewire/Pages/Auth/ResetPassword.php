<?php

namespace App\Livewire\Pages\Auth;

use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class ResetPassword extends Component
{
    public function render(): View
    {
        return view('livewire.pages.auth.reset-password')
            ->layout('layouts::app', ['seo' => Seo::make('Reset password')->noindex()]);
    }
}
