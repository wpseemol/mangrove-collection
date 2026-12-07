<?php

namespace App\Http\Requests\Auth;

use App\Rules\PhoneNumber;
use App\Rules\SafeText;
use App\Services\AuthService;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\HttpException;

class RegisterRequest extends FormRequest
{
    public function authorize(AuthService $auth): bool
    {
        return $auth->passwordLoginEnabled();
    }

    protected function failedAuthorization(): never
    {
        throw new HttpException(403, AuthService::PASSWORD_LOGIN_OFF);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...self::accountRules(),
            'remember' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Shared with the storefront's Livewire register form.
     *
     * @return array<string, mixed>
     */
    public static function accountRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', new SafeText],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:32', new PhoneNumber, 'unique:users,phone'],
            'password' => AuthService::passwordRules(),
        ];
    }
}
