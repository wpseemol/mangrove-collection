{{-- Toast stack (sonner replacement). Push toasts with `toast.success(...)` in JS or `$this->dispatch('toast', ...)` in Livewire. --}}
<div
    x-data
    class="pointer-events-none fixed inset-x-0 top-4 z-[100] flex flex-col items-center gap-2 px-4"
    aria-live="polite"
>
    <template x-for="item in $store.toasts.items" :key="item.id">
        <div
            x-transition:enter="transition duration-200 ease-out"
            x-transition:enter-start="-translate-y-2 opacity-0"
            x-transition:leave="transition duration-150 ease-in"
            x-transition:leave-end="opacity-0"
            role="status"
            class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl border bg-popover p-4 text-sm shadow-lg"
            :class="{
                'border-green-200 bg-green-50 text-green-900': item.type === 'success',
                'border-red-200 bg-red-50 text-red-900': item.type === 'error',
                'border-blue-200 bg-blue-50 text-blue-900': item.type === 'info',
            }"
        >
            <span class="mt-0.5 shrink-0">
                <template x-if="item.type === 'success'"><x-lucide-circle-check class="size-4" /></template>
                <template x-if="item.type === 'error'"><x-lucide-circle-x class="size-4" /></template>
                <template x-if="item.type === 'info'"><x-lucide-info class="size-4" /></template>
            </span>
            <div class="min-w-0 flex-1">
                <p class="font-medium" x-text="item.message"></p>
                <p x-show="item.description" class="mt-0.5 line-clamp-2 opacity-80" x-text="item.description"></p>
            </div>
            <template x-if="item.action">
                <a
                    :href="item.action.href"
                    wire:navigate
                    @click="$store.toasts.dismiss(item.id)"
                    class="shrink-0 rounded-md bg-primary px-2.5 py-1 text-xs font-medium text-primary-foreground hover:bg-primary/90"
                    x-text="item.action.label"
                ></a>
            </template>
            <button type="button" class="shrink-0 opacity-50 hover:opacity-100" @click="$store.toasts.dismiss(item.id)" aria-label="Dismiss">
                <x-lucide-x class="size-3.5" />
            </button>
        </div>
    </template>
</div>
