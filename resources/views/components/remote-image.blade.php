{{-- Fills its (relatively positioned) parent and falls back to the placeholder image on error. --}}
@props(['src' => null, 'alt' => '', 'priority' => false, 'sizes' => '(max-width: 768px) 50vw, 20vw'])

<img
    src="{{ $src ?: asset('assets/no-image.jpg') }}"
    alt="{{ $alt }}"
    sizes="{{ $sizes }}"
    @if ($priority) fetchpriority="high" @else loading="lazy" @endif
    decoding="async"
    onerror="this.onerror=null;this.src='{{ asset('assets/no-image.jpg') }}'"
    {{ $attributes->twMerge('absolute inset-0 size-full object-cover') }}
>
