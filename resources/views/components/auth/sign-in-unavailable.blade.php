{{-- Shown when the admin has switched off every customer sign-in method. --}}
<div class="py-4 text-center">
    <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-secondary text-primary">
        <x-lucide-lock-keyhole class="size-6" />
    </span>
    <p class="mt-4 font-semibold text-foreground">Sign-in is unavailable right now</p>
    <p class="mt-1 text-sm text-muted-foreground">Please try again later, or contact us if you need help with an order.</p>
    <x-ui.button :href="route('contact')" wire:navigate variant="outline" class="mt-5">Contact us</x-ui.button>
</div>
