@if ($discount || $outOfStock || ($product['is_featured'] ?? false))
    <div class="absolute top-2 left-2 z-10 flex flex-col items-start gap-1.5 sm:top-3 sm:left-3">
        @if ($discount)
            <span class="rounded-full bg-red-600 px-2.5 py-0.5 text-[11px] font-semibold text-white">-{{ $discount }}%</span>
        @endif
        @if (($product['is_featured'] ?? false) && ! $discount)
            <span class="rounded-full bg-gold px-2.5 py-0.5 text-[11px] font-semibold text-white">Featured</span>
        @endif
        @if ($outOfStock)
            <span class="rounded-full bg-black/75 px-2.5 py-0.5 text-[11px] font-semibold text-white">Sold out</span>
        @endif
    </div>
@endif
