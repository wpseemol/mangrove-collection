<?php

namespace App\Providers;

use App\Models\User;
use App\Services\SettingsService;
use App\Support\Tw;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\ComponentAttributeBag;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(SettingsService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->app->make(SettingsService::class)->applyRuntimeConfig();

        $this->configureRateLimiting();

        // Browsers authenticate with the HttpOnly session cookie only; Bearer tokens are ignored.
        Sanctum::getAccessTokenFromRequestUsing(fn () => null);

        ResetPassword::createUrlUsing(function (User $user, string $token) {
            $query = ['token' => $token, 'email' => $user->email];

            return $user->isStaff()
                ? url('/dashboard/reset-password').'?'.http_build_query($query)
                : route('password.reset', $query);
        });

        // `<div {{ $attributes->twMerge('p-2 bg-card') }}>`: the caller's classes override conflicting defaults.
        ComponentAttributeBag::macro('twMerge', function (?string ...$classes): ComponentAttributeBag {
            /** @var ComponentAttributeBag $this */
            return $this->except('class')->merge(['class' => Tw::merge(...$classes, ...[(string) $this->get('class', '')])]);
        });
    }

    protected function configureRateLimiting(): void
    {
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)
            ->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('auth', function (Request $request) {
            $identifier = strtolower(trim((string) $request->input('login', $request->input('email'))));

            return array_filter([
                Limit::perMinute(10)->by('auth-ip:'.$request->ip()),
                $identifier !== '' ? Limit::perMinute(5)->by('auth-login:'.$identifier) : null,
            ]);
        });

        RateLimiter::for('checkout', fn (Request $request) => Limit::perMinute(10)
            ->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('quote', fn (Request $request) => Limit::perMinute(60)
            ->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('newsletter', fn (Request $request) => [
            Limit::perMinute(5)->by('newsletter-ip:'.$request->ip()),
            Limit::perHour(30)->by('newsletter-ip-hour:'.$request->ip()),
        ]);

        RateLimiter::for('tracking', fn (Request $request) => Limit::perMinute(20)->by($request->ip()));

        // Phone/email buyer checks: slows down anyone trying numbers one after another.
        RateLimiter::for('review-verify', function (Request $request) {
            $contact = strtolower(trim((string) $request->input('contact')));

            return array_filter([
                Limit::perMinute(10)->by('review-ip:'.$request->ip()),
                Limit::perHour(60)->by('review-ip-hour:'.$request->ip()),
                $contact !== '' ? Limit::perMinute(5)->by('review-contact:'.sha1($contact)) : null,
            ]);
        });

        RateLimiter::for('uploads', fn (Request $request) => Limit::perMinute(20)
            ->by($request->user()?->id ?: $request->ip()));

        // Revealing a stored secret needs the admin's password, so guessing it is kept slow.
        RateLimiter::for('reveal-secret', fn (Request $request) => [
            Limit::perMinute(5)->by('reveal:'.($request->user()?->id ?: $request->ip())),
            Limit::perHour(30)->by('reveal-hour:'.($request->user()?->id ?: $request->ip())),
        ]);

        // Reads stay on the global `api` limit; creates, updates and deletes get a tighter one.
        RateLimiter::for('writes', fn (Request $request) => $request->isMethodSafe()
            ? Limit::none()
            : Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));
    }
}
