{{-- Plain text with `**bold**` and `[label](/path or https://link)`; each line becomes a paragraph. --}}
@props(['text' => '', 'linkClass' => null, 'strongClass' => null])

<div {{ $attributes->twMerge('space-y-3') }}>
    @foreach (\App\Support\HomeContent::paragraphs((string) $text) as $line)
        <p>{!! \App\Support\HomeContent::richLine($line, $linkClass, $strongClass) !!}</p>
    @endforeach
</div>
