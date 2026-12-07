<?php

namespace App\Support;

use App\Services\CartService;
use App\Services\SettingsService;

/**
 * Per-request storefront context for Blade: public settings and the cart badge.
 */
final class Site
{
    /**
     * Public settings (the same values `GET /api/v1/settings` returns).
     *
     * @return array<string, mixed>
     */
    public static function settings(): array
    {
        return once(fn () => app(SettingsService::class)->public());
    }

    public static function setting(string $key, mixed $default = null): mixed
    {
        return self::settings()[$key] ?? $default;
    }

    public static function name(): string
    {
        return (string) (self::setting('site_name') ?: Seo::SITE_NAME);
    }

    public static function logo(): string
    {
        return (string) (self::setting('site_logo') ?: asset('assets/logo.png'));
    }

    public static function currencySymbol(): string
    {
        return (string) (self::setting('currency_symbol') ?: '৳');
    }

    public static function price(float|int|string|null $amount): string
    {
        return Format::price($amount, self::currencySymbol());
    }

    public static function cartCount(): int
    {
        return app(CartService::class)->count();
    }

    /** `https://wa.me/8801...?text=...` for the WhatsApp number in settings, or null. */
    public static function whatsappUrl(?string $message = null): ?string
    {
        $number = preg_replace('/\D+/', '', (string) self::setting('whatsapp_number'));

        if ($number === '') {
            return null;
        }

        $text = $message ?? (string) self::setting('whatsapp_message');

        return 'https://wa.me/'.$number.($text !== '' ? '?text='.rawurlencode($text) : '');
    }

    /** `https://m.me/<page>` for the Messenger page in settings, or null. */
    public static function messengerUrl(): ?string
    {
        $page = trim((string) self::setting('messenger_page'));

        return $page !== '' ? 'https://m.me/'.rawurlencode($page) : null;
    }
}
