<?php

namespace App\Livewire;

use App\Services\NewsletterService;
use App\Support\HomeContent;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Newsletter card across the top edge of the footer on every page. Copy comes from the
 * `newsletter` block of the dashboard-managed home page.
 */
class NewsletterSignup extends Component
{
    /** Same pattern the old storefront checked before sending. */
    private const EMAIL_PATTERN = '/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/';

    /** Same limits as the `newsletter` rate limiter on `POST /api/v1/newsletter`. */
    private const LIMITS = [
        'newsletter-ip:' => [5, 60],
        'newsletter-ip-hour:' => [30, 3600],
    ];

    public string $email = '';

    public bool $subscribed = false;

    public function subscribe(NewsletterService $newsletter): void
    {
        $this->email = (string) NewsletterService::normalizeEmail($this->email);

        $this->validate(
            ['email' => ['required', 'string', 'max:255', 'email', 'regex:'.self::EMAIL_PATTERN]],
            [
                'email.required' => 'Please enter a valid email address.',
                'email.email' => 'Please enter a valid email address.',
                'email.regex' => 'Please enter a valid email address.',
            ],
        );

        $this->ensureIsNotRateLimited();

        $newsletter->subscribe($this->email, 'footer', request()->ip());

        $this->reset('email');
        $this->subscribed = true;
    }

    protected function ensureIsNotRateLimited(): void
    {
        $ip = (string) request()->ip();

        foreach (self::LIMITS as $prefix => [$maxAttempts]) {
            if (RateLimiter::tooManyAttempts($prefix.$ip, $maxAttempts)) {
                throw ValidationException::withMessages(['email' => 'Too many attempts. Please try again in a minute.']);
            }
        }

        foreach (self::LIMITS as $prefix => [, $decaySeconds]) {
            RateLimiter::hit($prefix.$ip, $decaySeconds);
        }
    }

    public function render(): View
    {
        return view('livewire.newsletter-signup', [
            'block' => HomeContent::get()['newsletter'],
        ]);
    }
}
