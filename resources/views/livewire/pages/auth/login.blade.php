<div>
    <x-auth.switcher mode="login" :redirect="$redirect">
        @if ($methods['none'])
            <x-auth.sign-in-unavailable />
        @elseif (! $methods['password'])
            <x-auth.social-buttons :divider="false" :redirect="$redirect" />
            <p class="mt-6 text-center text-sm text-muted-foreground">New here? Continuing with a social account creates yours automatically.</p>
        @else
            <form wire:submit="authenticate" class="space-y-4">
                <x-form-field id="login" label="Email or phone" :error="$errors->first('login')">
                    <x-ui.input
                        id="login"
                        wire:model="login"
                        autocomplete="username"
                        placeholder="you@example.com or 01XXXXXXXXX"
                        required
                        :invalid="$errors->has('login')"
                    />
                </x-form-field>
                <x-form-field id="password" label="Password" :error="$errors->first('password')">
                    <x-slot:hint>
                        <a href="{{ route('password.request') }}" wire:navigate class="text-xs text-primary hover:underline">Forgot password?</a>
                    </x-slot:hint>
                    <x-auth.password-input
                        id="password"
                        wire:model="password"
                        autocomplete="current-password"
                        required
                        :invalid="$errors->has('password')"
                    />
                </x-form-field>
                <label for="remember" class="flex cursor-pointer items-center gap-2 text-sm text-muted-foreground">
                    <x-ui.checkbox id="remember" wire:model="remember" />
                    Keep me signed in on this device
                </label>
                <x-ui.button type="submit" size="lg" class="w-full" wire:loading.attr="disabled" wire:target="authenticate">
                    <x-lucide-loader-circle class="size-4 animate-spin" wire:loading wire:target="authenticate" />
                    Log in
                </x-ui.button>
            </form>

            <x-auth.social-buttons :redirect="$redirect" />

            <p class="mt-6 text-center text-sm text-muted-foreground">
                New to Mangrove Collection?
                <a href="{{ route('register', array_filter(['redirect' => $redirect])) }}" wire:navigate.preserve-scroll class="font-medium text-primary hover:underline">Create an account</a>
            </p>
        @endif
    </x-auth.switcher>
</div>
