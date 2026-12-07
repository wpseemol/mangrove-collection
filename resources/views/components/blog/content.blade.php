{{-- Post body (already sanitised by the API when saved), with the editor's video placeholders turned into players. --}}
@use('App\Support\Blog')
@props(['html'])

<div {{ $attributes->twMerge('blog-content') }}>
    @foreach (Blog::contentParts($html) as $part)
        @if (isset($part['html']))
            <div class="contents">{!! $part['html'] !!}</div>
        @else
            <figure>
                <x-blog.video-embed :source="$part['video']" />
            </figure>
        @endif
    @endforeach
</div>
