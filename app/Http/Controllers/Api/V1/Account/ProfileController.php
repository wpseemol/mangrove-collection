<?php

namespace App\Http\Controllers\Api\V1\Account;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Services\AccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function __construct(protected AccountService $account) {}

    public function update(Request $request): UserResource
    {
        $user = $request->user();

        $data = $request->validate(AccountService::profileRules($user));

        return new UserResource($this->account->updateProfile($user, $data));
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $user = $request->user();

        $request->validate(AccountService::passwordRules($user));

        // Sign out every other browser; this one stays signed in.
        $this->account->updatePassword(
            $user,
            $request->input('current_password'),
            (string) $request->string('password'),
            $request->hasSession() ? $request->session()->getId() : null,
        );

        return response()->json(['message' => 'Password updated.']);
    }

    public function uploadAvatar(Request $request): UserResource
    {
        $request->validate(['avatar' => AccountService::avatarRules()]);

        return new UserResource($this->account->storeAvatar($request->user(), $request->file('avatar')));
    }
}
