{{-- Draws a category icon from `icon_nodes` (`[tag, attrs][]`), allowing only plain SVG shapes. --}}
@props(['nodes' => []])

@php
    $allowedTags = ['path', 'circle', 'rect', 'line', 'polyline', 'polygon', 'ellipse'];
    $allowedAttrs = ['d', 'cx', 'cy', 'r', 'rx', 'ry', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'width', 'height', 'points'];
@endphp

<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes->twMerge('size-5 shrink-0') }}>
    @foreach ($nodes ?? [] as [$tag, $attrs])
        @if (in_array($tag, $allowedTags, true))
            <{{ $tag }} @foreach ($attrs as $name => $value) @if (in_array($name, $allowedAttrs, true) && is_string($value)) {{ $name }}="{{ $value }}" @endif @endforeach />
        @endif
    @endforeach
</svg>
