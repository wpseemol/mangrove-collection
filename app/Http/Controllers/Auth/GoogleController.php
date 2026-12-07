<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

/**
 * Storefront "Continue with Google": server-side OAuth redirect flow (state kept in the session).
 * Errors go back to the login page as a flashed `auth_error`, which the page shows as a toast.
 */
class GoogleController extends Controller
{
    public const NOT_CONFIGURED = 'Google login is not configured.';

    public const FAILED = 'Unable to authenticate with Google.';

    public function __construct(protected AuthService $auth) {}

    public function redirect(Request $request): SymfonyRedirectResponse
    {
        if (! $this->auth->googleConfigured()) {
            return $this->backToLogin(self::NOT_CONFIGURED);
        }

        if ($target = AuthService::safeRedirect($request->query('redirect'))) {
            $request->session()->put('url.intended', url($target));
        }

        return $this->driver()->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if (! $this->auth->googleConfigured()) {
            return $this->backToLogin(self::NOT_CONFIGURED);
        }

        // The user closed the consent screen.
        if ($request->filled('error')) {
            return redirect()->route('login');
        }

        try {
            $googleUser = $this->driver()->user();
        } catch (Throwable $e) {
            report($e);

            return $this->backToLogin(self::FAILED);
        }

        try {
            $user = $this->auth->resolveGoogleUser($googleUser);
        } catch (ValidationException $e) {
            return $this->backToLogin((string) collect($e->errors())->flatten()->first());
        }

        $this->auth->startSession($request, $user, remember: true);

        // The dashboard shares this session cookie, so staff land there already signed in.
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

    protected function driver(): GoogleProvider
    {
        /** @var GoogleProvider */
        return Socialite::driver('google')->redirectUrl(route('auth.google.callback'));
    }
}
