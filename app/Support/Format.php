<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Display formatting shared by every storefront view (same output as the old React helpers).
 */
final class Format
{
    public const ORDER_STATUS_LABEL = [
        'pending' => 'Pending',
        'processing' => 'Processing',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ];

    public const PAYMENT_METHOD_LABEL = [
        'cod' => 'Cash on Delivery',
        'bkash' => 'bKash',
        'nagad' => 'Nagad',
        'rocket' => 'Rocket',
    ];

    public const PAYMENT_STATUS_LABEL = [
        'pending' => 'Payment pending',
        'verifying' => 'Verifying payment',
        'paid' => 'Paid',
        'failed' => 'Payment not verified',
        'refunded' => 'Refunded',
    ];

    /** `1,250.00 ৳` */
    public static function price(float|int|string|null $amount, string $symbol = '৳'): string
    {
        return number_format((float) ($amount ?? 0), 2).' '.$symbol;
    }

    /** `7 Dec 2026` */
    public static function date(CarbonInterface|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return ($value instanceof CarbonInterface ? $value : Carbon::parse($value))->format('j M Y');
    }

    public static function orderStatus(?string $status): string
    {
        return self::ORDER_STATUS_LABEL[$status] ?? ucfirst((string) $status);
    }

    public static function paymentMethod(?string $method): string
    {
        return self::PAYMENT_METHOD_LABEL[$method] ?? ucfirst((string) $method);
    }

    public static function paymentStatus(?string $status): string
    {
        return self::PAYMENT_STATUS_LABEL[$status] ?? ucfirst((string) $status);
    }
}
