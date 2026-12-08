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
    $currency = $currency ?? Site::currencySymbol();
@endphp

<ul class="divide-y">
    @foreach ($items as $item)
        @php
            $checked = in_array($item['variant_id'], $selectedIds, true);
            $unitPrice = (float) $item['price'];
            $lineTotal = $unitPrice * (int) $item['quantity'];
        @endphp
        <li
            wire:key="cart-item-{{ $item['variant_id'] }}"
            @class([
                'flex items-start transition-colors duration-200',
                $compact ? 'gap-2.5 p-3' : 'gap-3 p-5',
                $checked ? 'bg-brand/10' : 'bg-transparent',
            ])
        >
            <button
                type="button"
                wire:click="toggleSelected({{ $item['variant_id'] }})"
                aria-pressed="{{ $checked ? 'true' : 'false' }}"
                aria-label="{{ $checked ? 'Deselect' : 'Select' }} {{ $item['name'] }}"
                @class([
                    'mt-1 flex size-6 shrink-0 items-center justify-center rounded-full border transition-colors duration-200',
                    $checked
                        ? 'border-brand bg-brand text-brand-foreground'
                        : 'border-input bg-card text-transparent hover:border-brand/50',
                ])
            >
                <x-lucide-check class="size-3.5" stroke-width="3" />
            </button>
            <a
                href="{{ Catalog::productUrl($item['slug']) }}"
                wire:navigate
                @class([
                    'relative shrink-0 overflow-hidden rounded-xl border bg-muted transition-colors duration-200',
                    $compact ? 'size-16' : 'size-20 sm:size-24',
                    $checked ? 'border-brand/40' : 'border-border',
                ])
                @if ($compact) x-on:click="open = false" @endif
            >
                <x-remote-image :src="$item['image']" :alt="$item['name']" :sizes="$compact ? '64px' : '96px'" />
            </a>
            <div @class([
                'flex min-w-0 flex-1',
                $compact ? 'flex-col gap-2' : 'flex-col gap-3 sm:flex-row sm:items-center',
            ])>
                <div class="min-w-0 flex-1">
                    <a
                        href="{{ Catalog::productUrl($item['slug']) }}"
                        wire:navigate
                        @class([
                            'font-bangla line-clamp-2 text-foreground hover:text-brand',
                            $compact ? 'text-sm' : 'text-[15px]',
                        ])
                        @if ($compact) x-on:click="open = false" @endif
                    >
                        {{ $item['name'] }}
                    </a>
                    @if ($item['variant_title'])
                        <p class="mt-0.5 text-xs text-muted-foreground">{{ $item['variant_title'] }}</p>
                    @endif
                    <p @class([
                        'mt-0.5 font-medium transition-colors duration-200',
                        $compact ? 'text-xs' : 'text-sm',
                        $checked ? 'text-brand' : 'text-primary',
                    ])>
                        <span data-price-amount="{{ $unitPrice }}">
                            <span
                                wire:ignore
                                class="tabular-nums"
                                x-data="priceCounter({{ $unitPrice }}, @js($currency))"
                                x-text="display"
                            >{{ Site::price($unitPrice) }}</span>
                        </span>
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
                    <span
                        data-price-amount="{{ $lineTotal }}"
                        @class([
                            'font-semibold transition-colors duration-200',
                            $compact ? 'text-sm' : 'w-28 text-right text-sm',
                            $checked ? 'text-brand' : 'text-foreground',
                        ])
                    >
                        <span
                            wire:ignore
                            class="tabular-nums"
                            x-data="priceCounter({{ $lineTotal }}, @js($currency))"
                            x-text="display"
                        >{{ Site::price($lineTotal) }}</span>
                    </span>
                    <button
                        type="button"
                        aria-label="Remove {{ $item['name'] }}"
                        wire:click="remove({{ $item['variant_id'] }})"
                        class="flex size-8 shrink-0 items-center justify-center rounded-full text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
                    >
                        <x-lucide-trash-2 class="size-4" />
                    </button>
                </div>
            </div>
        </li>
    @endforeach
</ul>
