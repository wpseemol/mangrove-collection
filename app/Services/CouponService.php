<?php

namespace App\Services;

use App\Rules\SafeText;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Storefront promo codes configured in commerce settings (single active coupon).
 */
class CouponService
{
    public function __construct(protected SettingsService $settings) {}

    /**
     * @return array{code: string, type: string, value: float}|null
     */
    public function configured(): ?array
    {
        $code = strtoupper(trim((string) $this->settings->get('coupon_code', '')));
        $type = (string) $this->settings->get('coupon_type', 'percent');
        $value = (float) $this->settings->get('coupon_value', 0);

        if ($code === '' || $value <= 0 || ! in_array($type, ['percent', 'fixed'], true)) {
            return null;
        }

        return ['code' => $code, 'type' => $type, 'value' => $value];
    }

    /**
     * @return array{code: string, discount: float}
     *
     * @throws ValidationException
     */
    public function apply(?string $code, float $subtotal): array
    {
        $code = strtoupper(trim((string) $code));

        Validator::make(
            ['coupon' => $code],
            ['coupon' => ['required', 'string', 'max:40', new SafeText]],
            [],
            ['coupon' => 'coupon'],
        )->validate();

        $configured = $this->configured();

        if ($configured === null || $configured['code'] !== $code) {
            throw ValidationException::withMessages([
                'coupon' => 'This coupon code is not valid.',
            ]);
        }

        return [
            'code' => $configured['code'],
            'discount' => $this->discountAmount($configured, $subtotal),
        ];
    }

    /**
     * @param  array{code: string, type: string, value: float}  $configured
     */
    public function discountAmount(array $configured, float $subtotal): float
    {
        $subtotal = max(0, $subtotal);

        if ($configured['type'] === 'fixed') {
            return round(min($configured['value'], $subtotal), 2);
        }

        $percent = min(100, max(0, $configured['value']));

        return round($subtotal * ($percent / 100), 2);
    }
}
