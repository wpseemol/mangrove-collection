{{-- `source` comes from BlogVideo::source(): a provider iframe or one of our own uploaded files. --}}
@props(['source' => null, 'title' => null, 'autoplay' => false])

@if ($source)
    <div {{ $attributes->twMerge('relative aspect-video w-full overflow-hidden rounded-xl bg-black') }}>
        @if ($source['kind'] === 'iframe')
            <iframe
                src="{{ $autoplay ? $source['src'].(str_contains($source['src'], '?') ? '&' : '?').'autoplay=1' : $source['src'] }}"
                title="{{ $title ?: $source['title'] }}"
                loading="lazy"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen"
                referrerpolicy="strict-origin-when-cross-origin"
                sandbox="allow-scripts allow-same-origin allow-presentation allow-popups"
                allowfullscreen
                class="absolute inset-0 size-full border-0"
            ></iframe>
        @else
            <video src="{{ $source['src'] }}" controls playsinline preload="metadata" @if ($autoplay) autoplay @endif class="absolute inset-0 size-full object-contain">
                <track kind="captions">
            </video>
        @endif
    </div>
@endif
