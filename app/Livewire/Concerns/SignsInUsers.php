<?php

namespace App\Livewire\Concerns;

use App\Models\User;
use App\Services\AuthService;
use Livewire\Attributes\Url;

/**
 * Shared by the log in and sign up pages: the `?redirect=` target, the flashed Google sign-in error
 * and where to go once signed in.
 */
trait SignsInUsers
{
    /** Same-site path to return to after signing in (`/login?redirect=/checkout`). */
    #[Url(as: 'redirect', except: '')]
    public string $redirectTo = '';

    public function mountSignsInUsers(): void
    {
        if ($error = session('auth_error')) {
            $this->dispatch('toast', type: 'error', message: $error);
        }
    }

    protected function safeRedirect(): ?string
    {
        return AuthService::safeRedirect($this->redirectTo);
    }

    /**
     * The dashboard shares this session cookie, so staff land there already signed in.
     */
    protected function redirectAfterSignIn(User $user): void
    {
        if ($user->isStaff()) {
            session()->forget('url.intended');

            $this->redirect(route('dashboard'));

            return;
        }

        if ($target = $this->safeRedirect()) {
            session()->forget('url.intended');

            $this->redirect($target, navigate: true);

            return;
        }

        $this->redirectIntended(route('account'), navigate: true);
    }
}
