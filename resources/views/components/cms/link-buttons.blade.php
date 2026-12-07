{{-- Primary + secondary call-to-action links of a CMS block; `tone="dark"` for green backgrounds. --}}
@use('App\Support\CmsContent')
@use('Illuminate\View\ComponentAttributeBag')
@props(['primary' => ['', ''], 'secondary' => ['', ''], 'tone' => 'light'])

@php
    [$primaryLabel, $primaryUrl] = $primary;
    [$secondaryLabel, $secondaryUrl] = $secondary;
    $dark = $tone === 'dark';
    $navigate = fn (string $url) => new ComponentAttributeBag(CmsContent::isInternal($url) ? ['wire:navigate' => true] : []);
@endphp

@if (($primaryLabel && $primaryUrl) || ($secondaryLabel && $secondaryUrl))
    <div {{ $attributes->twMerge('mt-8 flex flex-wrap gap-3') }}>
        @if ($primaryLabel && $primaryUrl)
            <x-ui.button :attributes="$navigate($primaryUrl)" :href="CmsContent::href($primaryUrl)" size="lg" @class(['rounded-full', 'bg-white text-[#0d4a36] hover:bg-white/90' => $dark])>
                {{ $primaryLabel }} <x-lucide-arrow-right />
            </x-ui.button>
        @endif
        @if ($secondaryLabel && $secondaryUrl)
            <x-ui.button :attributes="$navigate($secondaryUrl)" :href="CmsContent::href($secondaryUrl)" size="lg" variant="outline" @class(['rounded-full', 'border-white/30 bg-transparent text-white hover:bg-white/10 hover:text-white' => $dark])>
                {{ $secondaryLabel }}
            </x-ui.button>
        @endif
    </div>
@endif
