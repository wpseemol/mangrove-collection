{{-- shadcn Avatar: the photo covers the initial, and is removed if it fails to load. --}}
@use('App\Support\Tw')
@props(['src' => null, 'name' => null, 'fallbackClass' => ''])

<span data-slot="avatar" {{ $attributes->twMerge('group/avatar relative flex size-8 shrink-0 rounded-full select-none after:absolute after:inset-0 after:rounded-full after:border after:border-border after:mix-blend-darken') }}>
    <span data-slot="avatar-fallback" class="{{ Tw::merge('flex size-full items-center justify-center rounded-full bg-muted text-sm text-muted-foreground', $fallbackClass) }}">{{ mb_strtoupper(mb_substr((string) $name, 0, 1)) ?: '?' }}</span>
    @if ($src)
        <img src="{{ $src }}" alt="" loading="lazy" decoding="async" onerror="this.remove()" class="absolute inset-0 aspect-square size-full rounded-full object-cover">
    @endif
</span>
