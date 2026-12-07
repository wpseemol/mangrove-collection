{{-- Inside the blog post page: signed-in readers toggle their like (`toggleLike`), guests are sent to sign in. --}}
@props(['engagement', 'signedIn' => false, 'loginUrl', 'size' => 'default'])

@php
    $liked = $engagement['liked'];
    $classes = \App\Support\Tw::merge(
        'rounded-full',
        $liked ? 'border-rose-200 bg-rose-50 text-rose-600 hover:bg-rose-100 hover:text-rose-700' : null,
        $size === 'lg' ? 'h-11 px-5' : null,
    );
@endphp

@if ($signedIn)
    <x-ui.button variant="outline" class="{{ $classes }}" aria-pressed="{{ $liked ? 'true' : 'false' }}" wire:click="toggleLike" wire:loading.attr="disabled" wire:target="toggleLike">
        <x-lucide-heart @class(['transition-transform', 'scale-110 fill-current' => $liked]) />
        <span class="tabular-nums">{{ $engagement['likes_count'] }}</span>
        <span class="sr-only">{{ $liked ? 'Unlike this article' : 'Like this article' }}</span>
    </x-ui.button>
@else
    <x-ui.button variant="outline" class="{{ $classes }}" :href="$loginUrl" wire:navigate title="Sign in to like">
        <x-lucide-heart class="transition-transform" />
        <span class="tabular-nums">{{ $engagement['likes_count'] }}</span>
        <span class="sr-only">Like this article</span>
    </x-ui.button>
@endif
