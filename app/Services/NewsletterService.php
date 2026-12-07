<?php

namespace App\Services;

use App\Models\NewsletterSubscriber;

/**
 * Newsletter sign-ups from the API and the storefront footer form.
 */
class NewsletterService
{
    public const SUCCESS_MESSAGE = "Thanks for subscribing! You'll be the first to hear about fresh arrivals and offers.";

    /** Lower-cased, trimmed address, so the same inbox is never stored twice. */
    public static function normalizeEmail(mixed $email): mixed
    {
        return is_string($email) ? strtolower(trim($email)) : $email;
    }

    /**
     * Subscribes a validated, normalized address. New, already subscribed and returning (unsubscribed)
     * addresses are handled alike, so callers can't reveal who is on the list.
     */
    public function subscribe(string $email, ?string $source = null, ?string $ipAddress = null): NewsletterSubscriber
    {
        $subscriber = NewsletterSubscriber::query()->firstOrNew(['email' => $email]);

        if ($subscriber->exists) {
            $subscriber->fill(['status' => 'subscribed', 'unsubscribed_at' => null]);
        } else {
            $subscriber->fill(['source' => $source, 'ip_address' => $ipAddress]);
        }

        $subscriber->save();

        return $subscriber;
    }
}
