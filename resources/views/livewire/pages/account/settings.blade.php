<div>
    <x-account.shell>
        <div class="space-y-6">
            <h1 class="font-heading text-3xl font-semibold text-foreground">Account settings</h1>

            <x-account.settings-card title="Profile" description="Your name and contact details.">
                <div class="mb-5 flex items-center gap-4">
                    <div class="relative" x-data>
                        <x-account.avatar :src="$user->avatar" :name="$user->name" class="size-16" wire:key="avatar-{{ md5((string) $user->avatar) }}" />
                        <button
                            type="button"
                            x-on:click="$refs.avatarInput.click()"
                            wire:loading.attr="disabled"
                            wire:target="avatar"
                            aria-label="Change photo"
                            class="absolute -right-1 -bottom-1 flex size-7 items-center justify-center rounded-full bg-primary text-white shadow"
                        >
                            <x-lucide-loader-circle class="size-3.5 animate-spin" wire:loading wire:target="avatar" />
                            <x-lucide-camera class="size-3.5" wire:loading.remove wire:target="avatar" />
                        </button>
                        <input
                            x-ref="avatarInput"
                            type="file"
                            accept="image/png,image/jpeg,image/webp"
                            class="hidden"
                            wire:model="avatar"
                        >
                    </div>
                    <p class="text-xs text-muted-foreground">JPG, PNG or WebP, up to 2 MB.</p>
                </div>

                <form wire:submit="saveProfile" class="grid gap-4 sm:grid-cols-2">
                    <x-form-field id="name" label="Full name" :error="$errors->first('name')" class="sm:col-span-2">
                        <x-ui.input id="name" wire:model="name" required :invalid="$errors->has('name')" />
                    </x-form-field>
                    <x-form-field id="email" label="Email" :error="$errors->first('email')">
                        <x-ui.input id="email" type="email" wire:model="email" required :invalid="$errors->has('email')" />
                    </x-form-field>
                    <x-form-field id="phone" label="Phone" :error="$errors->first('phone')">
                        <x-ui.input id="phone" type="tel" wire:model="phone" placeholder="01XXXXXXXXX" :invalid="$errors->has('phone')" />
                    </x-form-field>
                    <div class="sm:col-span-2">
                        <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="saveProfile">
                            <x-lucide-loader-circle class="size-4 animate-spin" wire:loading wire:target="saveProfile" />
                            Save changes
                        </x-ui.button>
                    </div>
                </form>
            </x-account.settings-card>

            @php($hasPassword = $user->password !== null)
            <x-account.settings-card
                :title="$hasPassword ? 'Change password' : 'Set a password'"
                :description="$hasPassword ? null : 'You signed up with Google. Set a password to also log in with email or phone.'"
            >
                <form wire:submit="updatePassword" class="grid gap-4 sm:grid-cols-2">
                    @if ($hasPassword)
                        <x-form-field id="current_password" label="Current password" :error="$errors->first('current_password')" class="sm:col-span-2">
                            <x-auth.password-input id="current_password" wire:model="current_password" autocomplete="current-password" required :invalid="$errors->has('current_password')" />
                        </x-form-field>
                    @endif
                    <x-form-field id="new_password" label="New password" :error="$errors->first('password')">
                        <x-auth.password-input id="new_password" wire:model="password" autocomplete="new-password" minlength="8" required :invalid="$errors->has('password')" />
                    </x-form-field>
                    <x-form-field id="new_password_confirmation" label="Confirm new password">
                        <x-auth.password-input id="new_password_confirmation" wire:model="password_confirmation" autocomplete="new-password" required />
                    </x-form-field>
                    <div class="sm:col-span-2">
                        <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="updatePassword">
                            <x-lucide-loader-circle class="size-4 animate-spin" wire:loading wire:target="updatePassword" />
                            Update password
                        </x-ui.button>
                    </div>
                </form>
            </x-account.settings-card>
        </div>
    </x-account.shell>
</div>
