<?php

namespace App\Livewire\Pages\Auth;

use App\Services\AuthService;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Target of the reset link in the email: /reset-password?token=...&email=...
 */
class ResetPassword extends Component
{
    #[Locked]
    public string $token = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $done = false;

    public function mount(): void
    {
        $this->token = (string) request()->query('token', '');
        $this->email = (string) request()->query('email', '');
    }

    public function resetPassword(AuthService $auth): void
    {
        $auth->throttle(request(), 'email', $this->email);

        $this->validate(AuthService::resetRules());

        $auth->resetPassword([
            'token' => $this->token,
            'email' => $this->email,
            'password' => $this->password,
            'password_confirmation' => $this->password_confirmation,
        ]);

        $this->reset('password', 'password_confirmation');
        $this->done = true;
    }

    public function render(): View
    {
        return view('livewire.pages.auth.reset-password')
            ->layout('layouts::app', ['seo' => Seo::make(
                'Reset password',
                'Choose a new password for your Mangrove Collection account.',
            )->noindex()]);
    }
}
