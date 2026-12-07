<?php

namespace App\Http\Requests;

use App\Models\Address;
use App\Services\CheckoutService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * The rules live in CheckoutService so the Livewire checkout page validates exactly the same way.
 */
class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return CheckoutService::rules($this->all());
    }

    protected function prepareForValidation(): void
    {
        $this->merge(CheckoutService::normalizePayment($this->all()));
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return CheckoutService::attributes();
    }

    public function after(): array
    {
        return [
            fn (Validator $validator) => app(CheckoutService::class)->validateSavedAddress($validator, $this->all(), $this->user('sanctum')),
        ];
    }

    public function savedAddress(): ?Address
    {
        return app(CheckoutService::class)->savedAddress($this->user('sanctum'), $this->input('address_id'));
    }

    /**
     * @return array<string, string|null>
     */
    public function shippingAddress(): array
    {
        return app(CheckoutService::class)->shippingAddress($this->validated(), $this->user('sanctum'));
    }
}
