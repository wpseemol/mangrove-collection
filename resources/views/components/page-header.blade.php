{{-- Title band at the top of inner pages. The slot is rendered on the right (e.g. a sort control). --}}
@props(['title', 'description' => null, 'breadcrumb' => []])

<div {{ $attributes->twMerge('mb-8 border-b bg-surface') }}>
    <div class="container pb-8">
        <x-breadcrumb :items="$breadcrumb" />
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="font-heading text-3xl font-semibold tracking-tight text-foreground md:text-4xl">{{ $title }}</h1>
                @if ($description)
                    <p class="mt-2 max-w-2xl text-[15px] text-muted-foreground">{{ $description }}</p>
                @endif
            </div>
            {{ $slot }}
        </div>
    </div>
</div>
