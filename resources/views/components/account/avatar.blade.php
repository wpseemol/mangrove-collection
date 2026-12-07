{{-- shadcn Avatar: the image, or the first letter of the name when it fails to load. --}}
@props(['src' => null, 'name' => null])

<span
    data-slot="avatar"
    x-data="{ failed: false }"
    {{ $attributes->twMerge('group/avatar relative flex size-8 shrink-0 rounded-full select-none after:absolute after:inset-0 after:rounded-full after:border after:border-border after:mix-blend-darken') }}
>
    <img
        x-show="! failed"
        x-on:error="failed = true"
        src="{{ $src ?: asset('assets/user-avatar.png') }}"
        alt=""
        data-slot="avatar-image"
        class="aspect-square size-full rounded-full object-cover"
    >
    <span
        x-show="failed"
        x-cloak
        data-slot="avatar-fallback"
        class="flex size-full items-center justify-center rounded-full bg-muted text-sm text-muted-foreground"
    >{{ mb_substr((string) $name, 0, 1) ?: 'U' }}</span>
</span>
