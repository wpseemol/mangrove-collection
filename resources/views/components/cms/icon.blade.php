{{-- Icon picked on the dashboard for a content block (unknown names fall back to a leaf). --}}
@props(['name' => 'leaf'])

@php
    $icons = ['leaf', 'shield-check', 'truck', 'wallet', 'fish', 'package-check', 'heart', 'star', 'clock', 'sparkles', 'award', 'phone'];
    $icon = in_array($name, $icons, true) ? $name : 'leaf';
@endphp

<x-dynamic-component :component="'lucide-'.$icon" {{ $attributes }} />
