@props(['seo' => null])

@php
    /** @var \App\Support\Seo $seo */
    $seo ??= Seo::make(Seo::SITE_TITLE)->absoluteTitle();
    $settings = Site::settings();
    $keywords = $seo->keywords ?: Seo::SITE_KEYWORDS;
    $robots = $seo->noindex
        ? 'noindex, follow'
        : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';
@endphp
<!DOCTYPE html>
<html lang="en" class="h-full antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#062b20">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $seo->fullTitle() }}</title>
    <meta name="description" content="{{ $seo->description }}">
    <meta name="keywords" content="{{ implode(', ', $keywords) }}">
    <meta name="application-name" content="{{ Seo::SITE_NAME }}">
    <meta name="creator" content="{{ Seo::SITE_NAME }}">
    <meta name="publisher" content="{{ Seo::SITE_NAME }}">
    <meta name="category" content="shopping">
    <meta name="robots" content="{{ $robots }}">
    <meta name="googlebot" content="{{ $robots }}">
    @if ($seo->canonical())
        <link rel="canonical" href="{{ $seo->canonical() }}">
    @endif

    <meta property="og:type" content="{{ $seo->article ? 'article' : 'website' }}">
    <meta property="og:site_name" content="{{ Seo::SITE_NAME }}">
    <meta property="og:locale" content="en_BD">
    <meta property="og:title" content="{{ $seo->fullTitle() }}">
    <meta property="og:description" content="{{ $seo->description }}">
    <meta property="og:image" content="{{ $seo->shareImage() }}">
    <meta property="og:image:alt" content="{{ $seo->image ? $seo->title : 'Mangrove Collection — fresh food from the Sundarbans' }}">
    @if ($seo->canonical())
        <meta property="og:url" content="{{ $seo->canonical() }}">
    @endif
    @if ($seo->article)
        @foreach (['publishedTime' => 'article:published_time', 'modifiedTime' => 'article:modified_time', 'section' => 'article:section'] as $key => $property)
            @if (filled($seo->article[$key] ?? null))
                <meta property="{{ $property }}" content="{{ $seo->article[$key] }}">
            @endif
        @endforeach
        @foreach ($seo->article['authors'] ?? [] as $author)
            <meta property="article:author" content="{{ $author }}">
        @endforeach
        @foreach ($seo->article['tags'] ?? [] as $tag)
            <meta property="article:tag" content="{{ $tag }}">
        @endforeach
    @endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seo->fullTitle() }}">
    <meta name="twitter:description" content="{{ $seo->description }}">
    <meta name="twitter:image" content="{{ $seo->shareImage() }}">

    @if (filled($settings['google_site_verification'] ?? null))
        <meta name="google-site-verification" content="{{ $settings['google_site_verification'] }}">
    @endif

    <link rel="icon" type="image/png" href="{{ ($settings['site_favicon'] ?? null) ?: asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">
    <link rel="manifest" href="{{ route('manifest') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @include('partials.site-json-ld')
    @foreach ($seo->jsonLd as $data)
        <script type="application/ld+json">{!! Seo::encodeJsonLd($data) !!}</script>
    @endforeach

    @include('partials.head-scripts')
</head>
<body class="flex min-h-full flex-col bg-background pb-[calc(4rem+env(safe-area-inset-bottom))] font-sans md:pb-0">
    @include('partials.body-scripts')

    @include('partials.top-bar')

    {{-- Header and menu slide away while scrolling down and return when scrolling up (see sticky-header.js). --}}
    <div
        class="sticky top-0 z-40 transition-transform duration-300 ease-out motion-reduce:transition-none"
        x-data="stickyHeader"
        x-bind:class="{ '-translate-y-full': hidden }"
        x-on:scroll.window.passive="onScroll()"
        x-on:focusin="reveal()"
    >
        @include('partials.site-header')
        @include('partials.main-nav')
    </div>

    <main class="flex-1 pb-12 md:pb-20">
        {{ $slot }}
    </main>

    <livewire:newsletter-signup />
    @include('partials.site-footer')
    @include('partials.mobile-bottom-nav')
    @include('partials.floating-social')

    @persist('cart-manager')
        <livewire:cart-manager />
    @endpersist

    @persist('toaster')
        <x-toaster />
    @endpersist

    @if (session('toast'))
        <script>
            document.addEventListener('livewire:navigated', () => window.toast?.[@js(session('toast.type', 'success'))]?.(@js(session('toast.message')), @js(session('toast', []))), { once: true })
        </script>
    @endif

    @livewireScriptConfig
</body>
</html>
