<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PasswordResetController extends Controller
{
    public function __construct(protected AuthService $auth) {}

    public function forgot(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email', 'max:255']]);

        // Identical response either way to avoid account enumeration.
        return response()->json(['message' => $this->auth->sendResetLink((string) $request->input('email'))]);
    }

    public function reset(Request $request): JsonResponse
    {
        $request->validate(AuthService::resetRules());

        $message = $this->auth->resetPassword($request->only('email', 'password', 'password_confirmation', 'token'));

        return response()->json(['message' => $message]);
    }
}
