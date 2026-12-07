{{-- `:items="[['label' => 'Shop', 'href' => route('shop')], ['label' => $product['name']]]"` (Home is added first). --}}
@props(['items' => []])

<nav aria-label="breadcrumb" {{ $attributes->twMerge('py-5') }}>
    <ol class="flex flex-wrap items-center gap-1.5 text-xs break-words text-muted-foreground sm:gap-2.5 sm:text-[13px]">
        <li class="inline-flex items-center gap-1.5">
            <a href="{{ url('/') }}" wire:navigate class="transition-colors hover:text-foreground">Home</a>
        </li>
        @foreach ($items as $item)
            <li role="presentation" aria-hidden="true" class="[&>svg]:size-3.5"><x-lucide-chevron-right /></li>
            <li class="inline-flex items-center gap-1.5">
                @if (! empty($item['href']))
                    <a href="{{ $item['href'] }}" wire:navigate class="transition-colors hover:text-foreground">{{ $item['label'] }}</a>
                @else
                    <span role="link" aria-disabled="true" aria-current="page" class="line-clamp-1 font-medium text-foreground">{{ $item['label'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
