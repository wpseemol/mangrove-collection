@props(['orientation' => 'horizontal'])

<div role="none" data-slot="separator" {{ $attributes->twMerge('shrink-0 bg-border', $orientation === 'vertical' ? 'w-px self-stretch' : 'h-px w-full') }}></div>
