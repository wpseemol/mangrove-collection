<?php

namespace App\Support;

use Illuminate\Cache\RateLimiting\Unlimited;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Applies a rate limiter registered in AppServiceProvider (`review-verify`, `uploads`...) to a
 * Livewire action. Keys are built like the `throttle:` middleware, so the storefront and the
 * JSON API share the same counters.
 */
final class NamedRateLimit
{
    /**
     * Counts one attempt; returns false (without counting) when any limit is exhausted.
     *
     * @param  array<string, mixed>  $input  request input the limiter reads (e.g. the typed contact)
     */
    public static function attempt(string $name, array $input = []): bool
    {
        $limits = self::limits($name, $input);

        foreach ($limits as $limit) {
            if (RateLimiter::tooManyAttempts($limit['key'], $limit['max'])) {
                return false;
            }
        }

        foreach ($limits as $limit) {
            RateLimiter::hit($limit['key'], $limit['decay']);
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return list<array{key: string, max: int, decay: int}>
     */
    private static function limits(string $name, array $input): array
    {
        $limiter = RateLimiter::limiter($name);

        if ($limiter === null) {
            return [];
        }

        $request = request()->duplicate(request: $input);
        $request->setUserResolver(fn (?string $guard = null) => auth()->guard($guard)->user());

        $result = $limiter($request);

        if ($result instanceof Unlimited) {
            return [];
        }

        return Collection::wrap($result)
            ->filter(fn ($limit) => ! $limit instanceof Unlimited && $limit->maxAttempts < PHP_INT_MAX)
            ->map(fn ($limit) => ['key' => md5($name.$limit->key), 'max' => (int) $limit->maxAttempts, 'decay' => (int) $limit->decaySeconds])
            ->values()
            ->all();
    }
}
