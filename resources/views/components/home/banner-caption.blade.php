{{-- Title and subtitle over the bottom of a banner image. --}}
@props(['banner', 'large' => false])

@if (filled($banner['title'] ?? null) || filled($banner['subtitle'] ?? null))
    <div @class([
        'absolute inset-0 flex flex-col justify-end bg-linear-to-t from-black/70 via-black/20 to-transparent text-white',
        'p-6 md:p-10' => $large,
        'p-5' => ! $large,
    ])>
        @if (filled($banner['title'] ?? null))
            <p @class([
                'font-heading font-semibold',
                'max-w-lg text-2xl md:text-4xl' => $large,
                'text-lg md:text-xl' => ! $large,
            ])>{{ $banner['title'] }}</p>
        @endif
        @if (filled($banner['subtitle'] ?? null))
            <p @class([
                'mt-1 text-white/85',
                'max-w-md text-sm md:text-base' => $large,
                'text-sm' => ! $large,
            ])>{{ $banner['subtitle'] }}</p>
        @endif
    </div>
@endif
