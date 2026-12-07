<?php

namespace App\Livewire\Pages\Auth;

use App\Livewire\Concerns\SignsInUsers;
use App\Rules\SafeText;
use App\Services\AuthService;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Login extends Component
{
    use SignsInUsers;

    public string $login = '';

    public string $password = '';

    public bool $remember = true;

    public function authenticate(AuthService $auth): void
    {
        $auth->throttle(request(), 'login', $this->login);

        $this->validate([
            'login' => ['required', 'string', 'max:255', new SafeText],
            'password' => ['required', 'string', 'max:128'],
        ]);

        $user = $auth->attemptStorefrontLogin($this->login, $this->password);

        $auth->startSession(request(), $user, $this->remember);

        $this->redirectAfterSignIn($user);
    }

    public function render(AuthService $auth): View
    {
        return view('livewire.pages.auth.login', [
            'methods' => $auth->loginMethods(),
            'redirect' => $this->safeRedirect(),
        ])->layout('layouts::app', ['seo' => Seo::make(
            'Log in',
            'Log in to your Mangrove Collection account to track orders, save addresses and check out faster.',
        )->path('/login')->noindex()]);
    }
}
