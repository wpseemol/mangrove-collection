{{-- Lucide icon picked from the dashboard's home icon list (`HomeContent::ICONS`); unknown names fall back to a leaf. --}}
@props(['name' => 'leaf'])

<x-dynamic-component :component="'lucide-'.(in_array($name, \App\Support\HomeContent::ICONS, true) ? $name : 'leaf')" {{ $attributes }} />
