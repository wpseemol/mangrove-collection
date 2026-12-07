<?php

namespace App\Services;

use App\Models\Address;
use App\Models\User;
use App\Rules\PhoneNumber;
use App\Rules\SafeText;
use App\Rules\SafeUrl;
use App\Support\UserSessions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Customer self-service (profile, password, avatar, address book), shared by the JSON API and the Livewire account pages.
 */
class AccountService
{
    /**
     * @return array<string, mixed>
     */
    public static function profileRules(User $user): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255', new SafeText],
            'email' => ['sometimes', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'phone' => ['nullable', 'string', 'max:32', new PhoneNumber, Rule::unique('users')->ignore($user)],
            'avatar' => ['nullable', 'string', 'max:2048', new SafeUrl],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateProfile(User $user, array $data): User
    {
        if (isset($data['email']) && $data['email'] !== $user->email) {
            $user->email_verified_at = null;
        }

        $user->fill($data)->save();

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    public static function passwordRules(User $user): array
    {
        return [
            'current_password' => [$user->password ? 'required' : 'nullable', 'string', 'max:128'],
            'password' => AuthService::passwordRules(),
        ];
    }

    /**
     * Sets the new password and signs out every other browser; the session with `$keepSessionId` stays signed in.
     *
     * @throws ValidationException
     */
    public function updatePassword(User $user, ?string $currentPassword, string $password, ?string $keepSessionId = null): void
    {
        if ($user->password && ! Hash::check((string) $currentPassword, $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'The current password is incorrect.']);
        }

        $user->forceFill(['password' => $password])->save();

        UserSessions::revoke($user, $keepSessionId);
    }

    /**
     * @return array<string, mixed>
     */
    public static function avatarRules(): array
    {
        return ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=64,min_height=64,max_width=4000,max_height=4000'];
    }

    /**
     * Re-encodes the image (dropping EXIF such as GPS location and anything smuggled in after the image data) and stores it.
     *
     * @throws ValidationException
     */
    public function storeAvatar(User $user, UploadedFile $file): User
    {
        $format = match ($file->getMimeType()) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpeg',
        };

        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if ($image === false) {
            throw ValidationException::withMessages(['avatar' => 'The avatar field must be an image.']);
        }

        imagesavealpha($image, true);
        ob_start();
        match ($format) {
            'png' => imagepng($image),
            'webp' => imagewebp($image, null, 90),
            default => imagejpeg($image, null, 90),
        };
        $binary = (string) ob_get_clean();

        $path = 'avatars/'.Str::random(40).'.'.($format === 'jpeg' ? 'jpg' : $format);
        Storage::disk('public')->put($path, $binary);

        $user->forceFill(['avatar' => Storage::disk('public')->url($path)])->save();

        return $user;
    }

    /**
     * The first address is always the default one; making an address the default clears the flag on the others.
     *
     * @param  array<string, mixed>  $data
     */
    public function createAddress(User $user, array $data): Address
    {
        return DB::transaction(function () use ($user, $data) {
            $isDefault = (bool) ($data['is_default'] ?? false) || ! $user->addresses()->exists();

            if ($isDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            return $user->addresses()->create([...$data, 'is_default' => $isDefault]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateAddress(User $user, Address $address, array $data): Address
    {
        DB::transaction(function () use ($user, $address, $data) {
            if ((bool) ($data['is_default'] ?? false)) {
                $user->addresses()->whereKeyNot($address->id)->update(['is_default' => false]);
            }

            $address->update($data);
        });

        return $address;
    }

    /**
     * Deleting the default address promotes the newest remaining one.
     */
    public function deleteAddress(User $user, Address $address): void
    {
        $address->delete();

        if ($address->is_default) {
            $user->addresses()->latest()->first()?->update(['is_default' => true]);
        }
    }
}
