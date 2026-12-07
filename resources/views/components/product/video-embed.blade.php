{{-- Product video player: an iframe for YouTube/Vimeo/Facebook (`embed`), else the uploaded file (`src`). --}}
@props(['embed' => null, 'src' => null, 'title' => 'Product video', 'autoplay' => false])

<div {{ $attributes->twMerge('relative aspect-video w-full overflow-hidden rounded-xl bg-black') }}>
    @if ($embed)
        <iframe
            src="{{ $autoplay ? $embed.(str_contains($embed, '?') ? '&' : '?').'autoplay=1' : $embed }}"
            title="{{ $title }}"
            loading="lazy"
            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen"
            referrerpolicy="strict-origin-when-cross-origin"
            sandbox="allow-scripts allow-same-origin allow-presentation allow-popups"
            allowfullscreen
            class="absolute inset-0 size-full border-0"
        ></iframe>
    @elseif ($src)
        <video src="{{ $src }}" controls playsinline preload="metadata" @if ($autoplay) autoplay @endif class="absolute inset-0 size-full object-contain">
            <track kind="captions">
        </video>
    @endif
</div>
