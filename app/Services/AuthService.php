<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\UserSessions;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Throwable;

/**
 * Customer and staff sign-in rules shared by the JSON API (dashboard) and the Livewire storefront:
 * email-or-phone login, the `password_login_enabled` switch, deactivated accounts, password resets,
 * social account linking (Google, Facebook, X/Twitter) and the `web` guard session.
 */
class AuthService
{
    public const PASSWORD_LOGIN_OFF = 'Email and password sign-in is turned off. Please use another sign-in option.';

    public const RESET_LINK_SENT = 'If an account exists for that email, a password reset link has been sent.';

    public const DEACTIVATED = 'Your account has been deactivated.';

    public function __construct(protected SettingsService $settings) {}

    /** @var list<string> */
    public const SOCIAL_PROVIDERS = ['google', 'facebook', 'twitter'];

    /**
     * Customer sign-in methods the admin has switched on in the dashboard.
     *
     * @return array{password: bool, google: bool, facebook: bool, twitter: bool, social: bool, none: bool}
     */
    public function loginMethods(): array
    {
        $password = $this->passwordLoginEnabled();
        $google = $this->providerConfigured('google');
        $facebook = $this->providerConfigured('facebook');
        $twitter = $this->providerConfigured('twitter');
        $social = $google || $facebook || $twitter;

        return [
            'password' => $password,
            'google' => $google,
            'facebook' => $facebook,
            'twitter' => $twitter,
            'social' => $social,
            'none' => ! $password && ! $social,
        ];
    }

    public function passwordLoginEnabled(): bool
    {
        return (bool) $this->settings->get('password_login_enabled');
    }

    public function isSocialProvider(string $provider): bool
    {
        return in_array($provider, self::SOCIAL_PROVIDERS, true);
    }

    /** Socialite driver name for a dashboard provider key. */
    public function socialiteDriver(string $provider): string
    {
        return match ($provider) {
            'twitter' => 'twitter-oauth-2',
            default => $provider,
        };
    }

    public function socialIdColumn(string $provider): string
    {
        return match ($provider) {
            'google' => 'google_id',
            'facebook' => 'facebook_id',
            'twitter' => 'twitter_id',
            default => throw new \InvalidArgumentException("Unknown social provider [{$provider}]."),
        };
    }

    public function providerConfigured(string $provider, bool $requireRedirect = false): bool
    {
        if (! $this->isSocialProvider($provider)) {
            return false;
        }

        $ready = (bool) $this->settings->get("{$provider}_login_enabled")
            && $this->settings->filled("{$provider}_client_id")
            && $this->settings->filled("{$provider}_client_secret");

        if (! $ready) {
            return false;
        }

        // API authorization-code flows need an explicit frontend redirect URI in settings.
        // Storefront OAuth falls back to the named callback route when the setting is empty.
        return ! $requireRedirect || $this->settings->filled("{$provider}_redirect_uri");
    }

    /** @deprecated Use providerConfigured('google') */
    public function googleConfigured(bool $requireRedirect = false): bool
    {
        return $this->providerConfigured('google', $requireRedirect);
    }

    /** Absolute callback URL registered with the provider (falls back to the storefront route). */
    public function providerRedirectUri(string $provider): string
    {
        $saved = $this->settings->get("{$provider}_redirect_uri");

        if (filled($saved)) {
            return (string) $saved;
        }

        return route('auth.social.callback', $provider, absolute: true);
    }

    /**
     * `login` accepts either an email address or a phone number.
     *
     * @throws ValidationException
     */
    public function findByCredentials(string $login, string $password, string $field = 'login'): User
    {
        $login = trim($login);
        $column = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        $user = User::query()->where($column, $column === 'email' ? strtolower($login) : $login)->first();

        // Checked against a throwaway hash when there is no account, so a quick reply never reveals which emails and phones are registered.
        $valid = Hash::check($password, $user?->password ?? Hash::make(Str::random(32)));

        if (! $user || $user->password === null || ! $valid) {
            throw ValidationException::withMessages([$field => __('auth.failed')]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([$field => self::DEACTIVATED]);
        }

        return $user;
    }

    /**
     * Storefront sign-in: turning off email/password sign-in only affects customers, so staff keep access to the dashboard.
     *
     * @throws ValidationException
     */
    public function attemptStorefrontLogin(string $login, string $password, string $field = 'login'): User
    {
        $user = $this->findByCredentials($login, $password, $field);

        if (! $user->isStaff() && ! $this->passwordLoginEnabled()) {
            throw ValidationException::withMessages([$field => self::PASSWORD_LOGIN_OFF]);
        }

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    public static function passwordRules(): array
    {
        return ['required', 'string', 'max:128', 'confirmed', PasswordRule::min(8)];
    }

    /**
     * @param  array{name: string, email: string, phone?: ?string, password: string}  $data
     */
    public function register(array $data): User
    {
        return User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'role' => UserRole::Customer,
        ]);
    }

    /**
     * Signs the user in on the `web` guard. A new session id + CSRF token prevents session fixation.
     */
    public function startSession(Request $request, User $user, bool $remember = false): void
    {
        Auth::guard('web')->login($user, $remember);

        ($request->hasSession() ? $request->session() : session()->driver())->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();
    }

    public function endSession(Request $request): void
    {
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }

    /**
     * Livewire counterpart of the `auth` rate limiter: 10 attempts a minute per IP, 5 per email/phone.
     *
     * @throws ValidationException
     */
    public function throttle(Request $request, string $field, ?string $identifier = null): void
    {
        $limits = ['storefront-auth-ip:'.$request->ip() => 10];
        $identifier = strtolower(trim((string) $identifier));

        if ($identifier !== '') {
            $limits['storefront-auth-login:'.sha1($identifier)] = 5;
        }

        foreach ($limits as $key => $maxAttempts) {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                $seconds = RateLimiter::availableIn($key);

                throw ValidationException::withMessages([
                    $field => __('auth.throttle', ['seconds' => $seconds, 'minutes' => (int) ceil($seconds / 60)]),
                ]);
            }
        }

        foreach (array_keys($limits) as $key) {
            RateLimiter::hit($key, 60);
        }
    }

    /**
     * Always reports success, so the form never reveals which emails have an account.
     */
    public function sendResetLink(string $email): string
    {
        try {
            // With customer password sign-in turned off, only staff can still get a reset link.
            $user = User::query()->where('email', $email)->first();

            if ($user && ($user->isStaff() || $this->passwordLoginEnabled())) {
                Password::sendResetLink(['email' => $email]);
            }
        } catch (Throwable $e) {
            report($e);
        }

        return self::RESET_LINK_SENT;
    }

    /**
     * @return array<string, mixed>
     */
    public static function resetRules(): array
    {
        return [
            'token' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9]+$/'],
            'email' => ['required', 'email', 'max:255'],
            'password' => self::passwordRules(),
        ];
    }

    /**
     * Sets the new password and signs the user out of every browser. Errors are reported on `email`.
     *
     * @param  array{token: string, email: string, password: string, password_confirmation: string}  $credentials
     *
     * @throws ValidationException
     */
    public function resetPassword(array $credentials): string
    {
        $broker = Password::broker();
        $user = $broker->getUser(['email' => $credentials['email']]);

        if (! $user) {
            throw ValidationException::withMessages(['email' => __(Password::INVALID_USER)]);
        }

        if (! $broker->tokenExists($user, $credentials['token'])) {
            throw ValidationException::withMessages(['email' => __(Password::INVALID_TOKEN)]);
        }

        if (! $user->isStaff() && ! $this->passwordLoginEnabled()) {
            throw ValidationException::withMessages(['email' => self::PASSWORD_LOGIN_OFF]);
        }

        $status = Password::reset(
            $credentials,
            function (User $user, string $password) {
                $user->forceFill(['password' => $password])->save();

                UserSessions::revoke($user);

                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return __($status);
    }

    /**
     * Finds the account for a social profile (by provider id, then by email), links it, or creates a new customer.
     *
     * @throws ValidationException
     */
    public function resolveSocialUser(string $provider, SocialiteUser $socialUser): User
    {
        if (! $this->isSocialProvider($provider)) {
            throw ValidationException::withMessages([$provider => 'Unsupported sign-in method.']);
        }

        $column = $this->socialIdColumn($provider);
        $email = strtolower((string) $socialUser->getEmail());
        $label = match ($provider) {
            'google' => 'Google',
            'facebook' => 'Facebook',
            'twitter' => 'X (Twitter)',
            default => $provider,
        };

        if ($email === '') {
            throw ValidationException::withMessages([
                $provider => "Your {$label} account did not share an email address. Allow email access and try again.",
            ]);
        }

        if ($provider === 'google') {
            $verified = $socialUser->user['email_verified'] ?? null;

            if ($verified !== true && $verified !== 'true') {
                throw ValidationException::withMessages([$provider => 'Your Google account email is not verified.']);
            }
        }

        $user = User::query()->where($column, $socialUser->getId())->first()
            ?? User::query()->where('email', $email)->first();

        if (! $user) {
            $user = User::query()->create([
                'name' => $socialUser->getName() ?: ($socialUser->getNickname() ?: $email),
                'email' => $email,
                'avatar' => $socialUser->getAvatar(),
                $column => $socialUser->getId(),
                'email_verified_at' => now(),
            ]);
        } else {
            $user->forceFill(array_filter([
                $column => $user->{$column} ?? $socialUser->getId(),
                'avatar' => $user->avatar ?? $socialUser->getAvatar(),
                'email_verified_at' => $user->email_verified_at ?? now(),
            ]))->save();
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([$provider => self::DEACTIVATED]);
        }

        return $user;
    }

    /**
     * @deprecated Use resolveSocialUser('google', $user)
     *
     * @throws ValidationException
     */
    public function resolveGoogleUser(SocialiteUser $googleUser): User
    {
        return $this->resolveSocialUser('google', $googleUser);
    }

    /**
     * Only same-site paths are honoured, so `?redirect=` cannot send users to another origin.
     * Browsers read `\` as `/` and drop tabs/newlines, so `/\evil.com` and `/<tab>/evil.com` are refused too.
     */
    public static function safeRedirect(?string $value): ?string
    {
        return $value !== null
            && preg_match('#^/(?![/\\\\])#', $value) === 1
            && preg_match('#[\\\\\x00-\x1F\x7F]#', $value) === 0
            ? $value
            : null;
    }
}
