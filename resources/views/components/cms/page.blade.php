{{-- A dashboard-managed text page (privacy policy, terms...): rich content plus optional title/description cards. --}}
@props(['page' => null, 'title'])

@php
    $heading = $page['title'] ?? $title;
    $sections = array_values(array_filter($page['sections'] ?? [], fn ($section) => is_array($section) && (filled($section['title'] ?? null) || filled($section['description'] ?? null))));
    $hasContent = filled($page['content'] ?? null) || count($sections) > 0;
@endphp

<div>
    <x-page-header :title="$heading" :description="$page['meta_description'] ?? null" :breadcrumb="[['label' => $heading]]" />
    <div class="container max-w-4xl">
        @if (! $hasContent)
            @if ($slot->isEmpty())
                <x-empty-state icon="file-text" title="Content coming soon" description="This page hasn't been published yet." />
            @endif
        @else
            @if (filled($page['content'] ?? null))
                <div class="prose-content">{!! $page['content'] !!}</div>
            @endif
            @if (count($sections) > 0)
                <div class="mt-10 grid gap-5 sm:grid-cols-2">
                    @foreach ($sections as $index => $section)
                        <div wire:key="section-{{ $section['id'] ?? $index }}" class="rounded-2xl border bg-surface/60 p-6">
                            @if (filled($section['title'] ?? null))
                                <h2 class="font-heading mb-2 text-lg font-semibold text-foreground">{{ $section['title'] }}</h2>
                            @endif
                            @foreach (explode("\n", (string) ($section['description'] ?? '')) as $line)
                                <p class="text-sm leading-relaxed text-muted-foreground">{{ $line }}</p>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            @endif
        @endif

        {{ $slot }}
    </div>
</div>
