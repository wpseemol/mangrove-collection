{{--
    Shared cart product lines for the cart page and the mini-cart drawer.
    Expects $items from CartService::items(), $selectedIds (list of variant ids),
    and Livewire quantities.* / remove() / toggleSelected().
    Pass compact=true to fit the narrower right drawer.
--}}
@php
    use App\Support\Catalog;
    use App\Support\Site;

    $compact = $compact ?? false;
    $selectedIds = $selectedIds ?? [];
@endphp

<ul class="divide-y">
    @foreach ($items as $item)
        @php
            $checked = in_array($item['variant_id'], $selectedIds, true);
        @endphp
        <li
            wire:key="cart-item-{{ $item['variant_id'] }}"
            @class(['flex items-start', $compact ? 'gap-2.5 p-3' : 'gap-3 p-5'])
        >
            <button
                type="button"
                wire:click="toggleSelected({{ $item['variant_id'] }})"
                aria-pressed="{{ $checked ? 'true' : 'false' }}"
                aria-label="{{ $checked ? 'Deselect' : 'Select' }} {{ $item['name'] }}"
                @class([
                    'mt-1 flex size-6 shrink-0 items-center justify-center rounded-full border transition-colors',
                    $checked
                        ? 'border-primary bg-primary text-primary-foreground'
                        : 'border-input bg-card text-transparent hover:border-primary/50',
                ])
            >
                <x-lucide-check class="size-3.5" stroke-width="3" />
            </button>
            <a
                href="{{ Catalog::productUrl($item['slug']) }}"
                wire:navigate
                @class([
                    'relative shrink-0 overflow-hidden rounded-xl border bg-muted',
                    $compact ? 'size-16' : 'size-20 sm:size-24',
                    ! $checked ? 'opacity-60' : '',
                ])
                @if ($compact) x-on:click="open = false" @endif
            >
                <x-remote-image :src="$item['image']" :alt="$item['name']" :sizes="$compact ? '64px' : '96px'" />
                @if ($checked)
                    <span class="absolute top-1 left-1 flex size-5 items-center justify-center rounded-full bg-primary text-primary-foreground shadow-sm ring-2 ring-background">
                        <x-lucide-check class="size-3" stroke-width="3" />
                    </span>
                @endif
            </a>
            <div @class([
                'flex min-w-0 flex-1',
                $compact ? 'flex-col gap-2' : 'flex-col gap-3 sm:flex-row sm:items-center',
                ! $checked ? 'opacity-60' : '',
            ])>
                <div class="min-w-0 flex-1">
                    <a
                        href="{{ Catalog::productUrl($item['slug']) }}"
                        wire:navigate
                        @class([
                            'font-bangla line-clamp-2 text-foreground hover:text-primary',
                            $compact ? 'text-sm' : 'text-[15px]',
                        ])
                        @if ($compact) x-on:click="open = false" @endif
                    >
                        {{ $item['name'] }}
                    </a>
                    @if ($item['variant_title'])
                        <p class="mt-0.5 text-xs text-muted-foreground">{{ $item['variant_title'] }}</p>
                    @endif
                    <p @class(['font-medium text-primary', $compact ? 'mt-0.5 text-xs' : 'mt-1 text-sm'])>
                        {{ Site::price($item['price']) }}
                    </p>
                </div>
                <div @class([
                    'flex items-center',
                    $compact ? 'justify-between gap-2' : 'gap-4',
                ])>
                    <x-quantity-input
                        size="sm"
                        :max="$item['stock']"
                        wire:model.live.debounce.300ms="quantities.{{ $item['variant_id'] }}"
                    />
                    <span @class([
                        'font-semibold text-foreground',
                        $compact ? 'text-sm' : 'w-24 text-right text-sm',
                    ])>
                        {{ Site::price($item['price'] * $item['quantity']) }}
                    </span>
                    <button
                        type="button"
                        aria-label="Remove {{ $item['name'] }}"
                        wire:click="remove({{ $item['variant_id'] }})"
                        class="flex size-8 items-center justify-center rounded-full text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
                    >
                        <x-lucide-trash-2 class="size-4" />
                    </button>
                </div>
            </div>
        </li>
    @endforeach
</ul>
