<?php

namespace App\Livewire\Pages\Auth;

use App\Http\Requests\Auth\RegisterRequest;
use App\Livewire\Concerns\SignsInUsers;
use App\Services\AuthService;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Register extends Component
{
    use SignsInUsers;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function register(AuthService $auth): void
    {
        $auth->throttle(request(), 'form', $this->email);

        if (! $auth->passwordLoginEnabled()) {
            throw ValidationException::withMessages(['form' => AuthService::PASSWORD_LOGIN_OFF]);
        }

        $this->phone = trim($this->phone);

        $data = $this->validate(RegisterRequest::accountRules());

        $user = $auth->register([...$data, 'phone' => $data['phone'] ?: null]);

        $auth->startSession(request(), $user, remember: true);

        $this->redirectAfterSignIn($user);
    }

    public function render(AuthService $auth): View
    {
        return view('livewire.pages.auth.register', [
            'methods' => $auth->loginMethods(),
            'redirect' => $this->safeRedirect(),
        ])->layout('layouts::app', ['seo' => Seo::make(
            'Create account',
            'Create a free Mangrove Collection account to track orders, save delivery addresses and review the products you buy.',
        )->path('/register')->noindex()]);
    }
}
