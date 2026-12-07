{{-- Like, comment count and share, shown under the post title. --}}
@props(['engagement', 'url', 'title', 'signedIn' => false, 'loginUrl'])

<div {{ $attributes->twMerge('flex flex-wrap items-center gap-2') }}>
    <x-blog.like-button :engagement="$engagement" :signed-in="$signedIn" :login-url="$loginUrl" />
    <x-ui.button variant="outline" class="rounded-full" href="#comments">
        <x-lucide-message-circle /> <span class="tabular-nums">{{ $engagement['comments_count'] }}</span>
        <span class="sr-only">comments</span>
    </x-ui.button>
    <x-blog.share-buttons :url="$url" :title="$title" :signed-in="$signedIn" :login-url="$loginUrl" />
</div>
