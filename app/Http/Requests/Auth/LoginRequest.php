<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Rules\SafeText;
use App\Services\AuthService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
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
            'login' => ['required', 'string', 'max:255', new SafeText],
            'password' => ['required', 'string', 'max:128'],
            'remember' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * `login` accepts either an email address or a phone number.
     *
     * @throws ValidationException
     */
    public function authenticate(): User
    {
        return app(AuthService::class)->findByCredentials((string) $this->string('login'), (string) $this->string('password'));
    }
}
