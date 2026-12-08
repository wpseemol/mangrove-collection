<?php

namespace App\Http\Requests;

use App\Rules\PhoneNumber;
use App\Rules\TransactionId;
use App\Support\Wallets;
use Illuminate\Foundation\Http\FormRequest;

class SubmitPaymentRequest extends FormRequest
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
        return [
            'payment_account_id' => ['required', 'integer'],
            'transaction_id' => ['nullable', 'string', new TransactionId],
            'payment_sender_number' => ['nullable', 'string', 'size:3', 'regex:/^\d{3}$/'],
            // Guests prove ownership with the phone number used on the order.
            'phone' => ['nullable', 'string', 'max:32', new PhoneNumber],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            foreach (Wallets::validatePayment(
                (string) $this->input('payment_sender_number', ''),
                (string) $this->input('transaction_id', ''),
            ) as $field => $message) {
                $validator->errors()->add($field, $message);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'payment_account_id' => 'payment account',
            'transaction_id' => 'transaction ID',
            'payment_sender_number' => 'last 3 digits',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'transaction_id' => TransactionId::normalize($this->input('transaction_id')),
            'payment_sender_number' => is_string($this->input('payment_sender_number'))
                ? Wallets::cleanSenderDigits($this->input('payment_sender_number'))
                : $this->input('payment_sender_number'),
        ]);
    }
}
