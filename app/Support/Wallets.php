<?php

namespace App\Support;

/**
 * Mobile wallets customers pay into manually (Send Money + last 3 digits and/or transaction ID).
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

    /** Keep only the digits the customer typed for the last-3 proof field. */
    public static function cleanSenderDigits(?string $value): string
    {
        return substr((string) preg_replace('/\D+/', '', (string) $value), 0, 3);
    }

    /**
     * At least one of last-3 digits or TrxID is required; both may be provided.
     *
     * @return array<string, string>
     */
    public static function validatePayment(string $senderNumber, string $transactionId): array
    {
        $errors = [];
        $sender = self::cleanSenderDigits($senderNumber);
        $trx = self::cleanTransactionId($transactionId);

        $hasSender = preg_match('/^\d{3}$/', $sender) === 1;
        $hasTrx = preg_match('/^[A-Z0-9]{6,20}$/', $trx) === 1;

        if ($sender !== '' && ! $hasSender) {
            $errors['payment_sender_number'] = 'Enter exactly 3 digits.';
        }

        if ($trx !== '' && ! $hasTrx) {
            $errors['transaction_id'] = 'The Transaction ID should be 6–20 letters or digits.';
        }

        if (! $hasSender && ! $hasTrx) {
            $message = 'Enter the last 3 digits of your wallet number or the Transaction ID (or both).';
            $errors['payment_sender_number'] = $errors['payment_sender_number'] ?? $message;
            $errors['transaction_id'] = $errors['transaction_id'] ?? $message;
        }

        return $errors;
    }
}
