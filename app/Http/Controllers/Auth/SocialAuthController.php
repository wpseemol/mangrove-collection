<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

/**
 * Storefront social sign-in (Google, Facebook, Twitter/X): server-side OAuth with session state.
 * Errors flash back to login as `auth_error`.
 */
class SocialAuthController extends Controller
{
    public function __construct(protected AuthService $auth) {}

    public function redirect(Request $request, string $provider): SymfonyRedirectResponse|RedirectResponse
    {
        if (! $this->auth->isSocialProvider($provider) || ! $this->auth->providerConfigured($provider)) {
            return $this->backToLogin($this->notConfiguredMessage($provider));
        }

        if ($target = AuthService::safeRedirect($request->query('redirect'))) {
            $request->session()->put('url.intended', url($target));
        }

        return $this->driver($provider)->redirect();
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        if (! $this->auth->isSocialProvider($provider) || ! $this->auth->providerConfigured($provider)) {
            return $this->backToLogin($this->notConfiguredMessage($provider));
        }

        if ($request->filled('error') || $request->filled('denied')) {
            return redirect()->route('login');
        }

        try {
            $socialUser = $this->driver($provider)->user();
        } catch (Throwable $e) {
            report($e);

            return $this->backToLogin($this->failedMessage($provider));
        }

        try {
            $user = $this->auth->resolveSocialUser($provider, $socialUser);
        } catch (ValidationException $e) {
            return $this->backToLogin((string) collect($e->errors())->flatten()->first());
        }

        $this->auth->startSession($request, $user, remember: true);

        if ($user->isStaff()) {
            $request->session()->forget('url.intended');

            return redirect()->route('dashboard');
        }

        return redirect()->intended(route('account'));
    }

    protected function backToLogin(string $message): RedirectResponse
    {
        return redirect()->route('login')->with('auth_error', $message);
    }

    protected function notConfiguredMessage(string $provider): string
    {
        return match ($provider) {
            'google' => 'Google login is not configured.',
            'facebook' => 'Facebook login is not configured.',
            'twitter' => 'X (Twitter) login is not configured.',
            default => 'That sign-in method is not configured.',
        };
    }

    protected function failedMessage(string $provider): string
    {
        return match ($provider) {
            'google' => 'Unable to authenticate with Google.',
            'facebook' => 'Unable to authenticate with Facebook.',
            'twitter' => 'Unable to authenticate with X (Twitter).',
            default => 'Unable to authenticate with that provider.',
        };
    }

    protected function driver(string $provider): Provider
    {
        $driver = Socialite::driver($this->auth->socialiteDriver($provider))
            ->redirectUrl($this->auth->providerRedirectUri($provider));

        return match ($provider) {
            'facebook' => $driver->scopes(['email', 'public_profile']),
            'twitter' => $driver->scopes(['tweet.read', 'users.read', 'users.email', 'offline.access']),
            default => $driver,
        };
    }
}
