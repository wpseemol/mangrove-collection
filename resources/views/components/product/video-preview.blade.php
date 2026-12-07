{{-- Still frame for the product video: the YouTube thumbnail or first photo, else the uploaded file's first frame, else a brand gradient. --}}
@props(['video', 'alt' => ''])

@if ($video['poster'])
    <x-remote-image :src="$video['poster']" :alt="$alt" sizes="(max-width: 768px) 100vw, 50vw" class="object-cover" />
@elseif ($video['uploaded'])
    <video src="{{ $video['url'] }}#t=0.5" preload="metadata" muted playsinline class="absolute inset-0 size-full object-cover"></video>
@else
    <span class="absolute inset-0 bg-linear-to-br from-forest to-primary"></span>
@endif
