<?php

namespace App\Livewire\Pages\Account;

use App\Livewire\Concerns\RedirectsStaffToDashboard;
use App\Services\AccountService;
use App\Services\AuthService;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class Settings extends Component
{
    use RedirectsStaffToDashboard;
    use WithFileUploads;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    /** @var TemporaryUploadedFile|null */
    public $avatar = null;

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        $user = auth()->user();

        $this->name = (string) $user->name;
        $this->email = (string) $user->email;
        $this->phone = (string) $user->phone;
    }

    public function saveProfile(AccountService $account): void
    {
        $user = auth()->user();
        $rules = AccountService::profileRules($user);

        $this->phone = trim($this->phone);

        $data = $this->validate([
            'name' => ['required', ...$rules['name']],
            'email' => ['required', ...$rules['email']],
            'phone' => $rules['phone'],
        ]);

        $account->updateProfile($user, [...$data, 'phone' => $data['phone'] ?: null]);

        $this->dispatch('toast', type: 'success', message: 'Profile updated.');
    }

    /**
     * Uploads as soon as a photo is picked; problems are shown as a toast, like the old storefront.
     */
    public function updatedAvatar(): void
    {
        try {
            $this->validate(['avatar' => AccountService::avatarRules()]);

            // Same limit as the `uploads` rate limiter on the API.
            $key = 'storefront-uploads:'.auth()->id();

            if (RateLimiter::tooManyAttempts($key, 20)) {
                throw ValidationException::withMessages(['avatar' => __('Too Many Attempts.')]);
            }

            RateLimiter::hit($key, 60);

            app(AccountService::class)->storeAvatar(auth()->user(), $this->avatar);

            $this->dispatch('toast', type: 'success', message: 'Photo updated.');
        } catch (ValidationException $e) {
            $this->dispatch('toast', type: 'error', message: $e->validator->errors()->first('avatar') ?: $e->getMessage());
        } finally {
            $this->avatar = null;
        }
    }

    public function updatePassword(AccountService $account, AuthService $auth): void
    {
        $user = auth()->user();

        $auth->throttle(request(), 'current_password', $user->email);

        $this->validate(AccountService::passwordRules($user));

        // Sign out every other browser; this one stays signed in.
        $account->updatePassword($user, $this->current_password, $this->password, session()->getId());

        $this->reset('current_password', 'password', 'password_confirmation');
        $this->dispatch('toast', type: 'success', message: 'Password updated. Other devices have been logged out.');
    }

    public function render(): View
    {
        return view('livewire.pages.account.settings', [
            'user' => auth()->user(),
        ])->layout('layouts::app', ['seo' => Seo::make('Settings | My account')->noindex()]);
    }
}
