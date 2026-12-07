{{-- Plain text with `**bold**` and `[label](/path or https://link)`; each line becomes a paragraph. --}}
@use('App\Support\CmsContent')
@props(['text' => '', 'linkClass' => '', 'strongClass' => ''])

<div {{ $attributes->twMerge('space-y-3') }}>
    @foreach (CmsContent::paragraphs($text) as $line)
        <p>{{ CmsContent::inline($line, $linkClass, $strongClass) }}</p>
    @endforeach
</div>
