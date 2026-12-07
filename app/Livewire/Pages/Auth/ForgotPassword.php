<?php

namespace App\Livewire\Pages\Auth;

use App\Services\AuthService;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class ForgotPassword extends Component
{
    public string $email = '';

    /** Confirmation shown once the form was sent (the same whether or not the account exists). */
    public ?string $status = null;

    public function sendLink(AuthService $auth): void
    {
        $auth->throttle(request(), 'email', $this->email);

        $this->validate(['email' => ['required', 'email', 'max:255']]);

        $this->status = $auth->sendResetLink($this->email);
    }

    public function render(AuthService $auth): View
    {
        return view('livewire.pages.auth.forgot-password', [
            'methods' => $auth->loginMethods(),
        ])->layout('layouts::app', ['seo' => Seo::make(
            'Forgot password',
            'Reset the password for your Mangrove Collection account.',
        )->path('/forgot-password')->noindex()]);
    }
}
