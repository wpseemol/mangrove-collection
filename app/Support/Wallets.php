<?php

namespace App\Support;

/**
 * Mobile wallets customers pay into manually (Send Money + transaction ID), as shown on the storefront.
 */
final class Wallets
{
    /** @var array<string, array{name: string, color: string, dial: string}> */
    public const WALLETS = [
        'bkash' => ['name' => 'bKash', 'color' => '#E2136E', 'dial' => '*247#'],
        'nagad' => ['name' => 'Nagad', 'color' => '#EC1C24', 'dial' => '*167#'],
        'rocket' => ['name' => 'Rocket', 'color' => '#8C3494', 'dial' => '*322#'],
    ];

    public static function isWallet(?string $method): bool
    {
        return $method !== null && $method !== '' && $method !== 'cod';
    }

    /**
     * @return array{name: string, color: string, dial: string}
     */
    public static function get(string $method): array
    {
        return self::WALLETS[$method] ?? ['name' => ucfirst($method), 'color' => '#0d4a36', 'dial' => ''];
    }

    /** 01712345678 → 01712-345678, easier to read aloud and type into a wallet app. */
    public static function formatNumber(?string $number): string
    {
        if ($number === null || $number === '') {
            return '';
        }

        return preg_match('/^\d{11,12}$/', $number) === 1 ? substr($number, 0, 5).'-'.substr($number, 5) : $number;
    }

    /** Keeps what the customer types close to what the API stores: letters and digits, upper case. */
    public static function cleanTransactionId(?string $value): string
    {
        return substr((string) preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $value)), 0, 20);
    }

    /**
     * Mirrors the storefront's instant checks so customers see mistakes before anything is saved.
     *
     * @return array<string, string>
     */
    public static function validatePayment(string $senderNumber, string $transactionId): array
    {
        $errors = [];
        $sender = trim($senderNumber);

        if ($sender === '') {
            $errors['payment_sender_number'] = 'Enter the number you sent the money from.';
        } elseif (preg_match('/^\+?[0-9][0-9\s\-()]{5,19}$/', $sender) !== 1) {
            $errors['payment_sender_number'] = 'Enter a valid phone number.';
        }

        if ($transactionId === '') {
            $errors['transaction_id'] = 'Enter the Transaction ID from your payment SMS.';
        } elseif (preg_match('/^[A-Z0-9]{6,20}$/', $transactionId) !== 1) {
            $errors['transaction_id'] = 'The Transaction ID should be 6–20 letters or digits.';
        }

        return $errors;
    }
}
