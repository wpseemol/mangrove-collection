{{-- Wraps a banner in its link when linking is enabled, otherwise in a plain div. `$banner` is a BannerResource array. --}}
@props(['banner'])

@if (($banner['link_enabled'] ?? false) && filled($banner['link_url'] ?? null))
    <a href="{{ $banner['link_url'] }}" @if (\App\Support\HomeContent::isSitePath($banner['link_url'])) wire:navigate @endif {{ $attributes }}>{{ $slot }}</a>
@else
    <div {{ $attributes }}>{{ $slot }}</div>
@endif
