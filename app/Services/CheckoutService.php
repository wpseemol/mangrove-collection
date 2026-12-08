<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Models\Address;
use App\Models\Order;
use App\Models\User;
use App\Rules\PhoneNumber;
use App\Rules\SafeText;
use App\Rules\TransactionId;
use App\Support\Wallets;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator as ValidatorInstance;

/**
 * Storefront checkout rules shared by `POST /api/v1/checkout` (CheckoutRequest) and the Livewire checkout page,
 * plus guest order tracking.
 */
class CheckoutService
{
    public function __construct(protected OrderService $orders) {}

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function rules(array $input): array
    {
        $usingSavedAddress = filled($input['address_id'] ?? null);
        $addressRequired = $usingSavedAddress ? 'nullable' : 'required';

        return [
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.variant_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],

            'shipping_method_id' => ['required', 'integer'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'payment_account_id' => ['nullable', 'integer'],
            'transaction_id' => ['nullable', 'string', new TransactionId],
            'payment_sender_number' => ['nullable', 'string', 'size:3', 'regex:/^\d{3}$/'],
            'customer_note' => ['nullable', 'string', 'max:1000', new SafeText],
            'coupon' => ['nullable', 'string', 'max:40', new SafeText],

            'address_id' => ['nullable', 'integer'],
            'address' => [$addressRequired, 'array'],
            'address.name' => [$addressRequired, 'string', 'max:255', new SafeText],
            'address.email' => ['nullable', 'email', 'max:255'],
            'address.phone' => [$addressRequired, 'string', 'max:32', new PhoneNumber],
            'address.region' => ['nullable', 'string', 'max:255', new SafeText],
            'address.city' => ['nullable', 'string', 'max:255', new SafeText],
            'address.zone' => ['nullable', 'string', 'max:255', new SafeText],
            'address.landmark' => ['nullable', 'string', 'max:255', new SafeText],
            'address.full_address' => [$addressRequired, 'string', 'max:1000', new SafeText],
            'address.latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'address.longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'save_address' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'items.*.variant_id' => 'product',
            'items.*.quantity' => 'quantity',
            'shipping_method_id' => 'delivery method',
            'payment_account_id' => 'payment account',
            'transaction_id' => 'transaction ID',
            'payment_sender_number' => 'last 3 digits',
            'coupon' => 'coupon',
            'address.name' => 'name',
            'address.email' => 'email',
            'address.phone' => 'phone number',
            'address.region' => 'division',
            'address.city' => 'district / city',
            'address.zone' => 'area',
            'address.landmark' => 'landmark',
            'address.full_address' => 'full address',
            'address.latitude' => 'latitude',
            'address.longitude' => 'longitude',
            'latitude' => 'latitude',
            'longitude' => 'longitude',
        ];
    }

    /**
     * Wallet fields are cleaned up before validation, and dropped for cash on delivery.
     *
     * @param  array<string, mixed>  $input
     * @return array{payment_account_id?: mixed, transaction_id: mixed, payment_sender_number: mixed}
     */
    public static function normalizePayment(array $input): array
    {
        if (! self::isWallet($input)) {
            return ['payment_account_id' => null, 'transaction_id' => null, 'payment_sender_number' => null];
        }

        $sender = $input['payment_sender_number'] ?? null;

        return [
            'transaction_id' => TransactionId::normalize($input['transaction_id'] ?? null),
            'payment_sender_number' => is_string($sender) ? Wallets::cleanSenderDigits($sender) : $sender,
        ];
    }

    /**
     * Rejects a saved address that doesn't belong to the customer (runs after the rules).
     */
    public function validateSavedAddress(ValidatorInstance $validator, array $input, ?User $user): void
    {
        if (filled($input['address_id'] ?? null) && ! $this->savedAddress($user, $input['address_id'])) {
            $validator->errors()->add('address_id', 'The selected address is invalid.');
        }
    }

    /**
     * Validates checkout input exactly like `POST /api/v1/checkout`.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function validate(array $input, ?User $user): array
    {
        $input = [...$input, ...self::normalizePayment($input)];

        return Validator::make($input, self::rules($input), [], self::attributes())
            ->after(function (ValidatorInstance $validator) use ($input, $user): void {
                if (self::isWallet($input)) {
                    foreach (Wallets::validatePayment(
                        (string) ($input['payment_sender_number'] ?? ''),
                        (string) ($input['transaction_id'] ?? ''),
                    ) as $field => $message) {
                        $validator->errors()->add($field, $message);
                    }
                }

                $this->validateSavedAddress($validator, $input, $user);
            })
            ->validate();
    }

    public function savedAddress(?User $user, mixed $addressId): ?Address
    {
        if (! $user || blank($addressId) || ! is_numeric($addressId)) {
            return null;
        }

        return $user->addresses()->find((int) $addressId);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, string|null>
     */
    public function shippingAddress(array $validated, ?User $user): array
    {
        if ($address = $this->savedAddress($user, $validated['address_id'] ?? null)) {
            $shipping = $address->toShippingArray();
        } else {
            $address = (array) ($validated['address'] ?? []);

            $shipping = [
                'name' => $address['name'],
                'email' => $address['email'] ?? null,
                'phone' => $address['phone'],
                'region' => $address['region'] ?? null,
                'city' => $address['city'] ?? null,
                'zone' => $address['zone'] ?? null,
                'landmark' => $address['landmark'] ?? null,
                'full_address' => $address['full_address'],
                'latitude' => $address['latitude'] ?? null,
                'longitude' => $address['longitude'] ?? null,
            ];
        }

        $latitude = $validated['latitude'] ?? $validated['address']['latitude'] ?? $shipping['latitude'] ?? null;
        $longitude = $validated['longitude'] ?? $validated['address']['longitude'] ?? $shipping['longitude'] ?? null;

        return [
            ...$shipping,
            'latitude' => $latitude !== null && $latitude !== '' ? (float) $latitude : null,
            'longitude' => $longitude !== null && $longitude !== '' ? (float) $longitude : null,
        ];
    }

    /**
     * Places a validated checkout. Signed-in customers can save a new delivery address to their account.
     *
     * @param  array<string, mixed>  $validated
     */
    public function place(array $validated, ?User $user): Order
    {
        $address = $this->shippingAddress($validated, $user);

        $order = $this->orders->place([
            ...Arr::only($validated, ['items', 'shipping_method_id', 'payment_method', 'payment_account_id', 'transaction_id', 'payment_sender_number', 'customer_note', 'coupon']),
            'address' => $address,
        ], $user);

        if ($user && filter_var($validated['save_address'] ?? false, FILTER_VALIDATE_BOOL) && blank($validated['address_id'] ?? null)) {
            $user->addresses()->create([
                ...$address,
                'is_default' => ! $user->addresses()->exists(),
            ]);
        }

        return $order;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public static function trackingRules(): array
    {
        return [
            'order_number' => ['required', 'string', 'max:32', 'regex:/^[A-Za-z0-9\-]+$/'],
            'phone' => ['required', 'string', 'max:32', new PhoneNumber],
        ];
    }

    /**
     * Guest order tracking: both the order number and the phone used at checkout must match.
     */
    public function track(string $orderNumber, string $phone): ?Order
    {
        return Order::query()
            ->where('order_number', $orderNumber)
            ->where('customer_phone', $phone)
            ->with(['items', 'latestPayment'])
            ->first();
    }

    /**
     * @param  array<string, mixed>  $input
     */
    protected static function isWallet(array $input): bool
    {
        $method = $input['payment_method'] ?? null;

        return is_string($method) && (PaymentMethod::tryFrom($method)?->isWallet() ?? false);
    }
}
