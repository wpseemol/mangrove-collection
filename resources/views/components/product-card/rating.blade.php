@if (($product['rating']['count'] ?? 0) > 0)
    <p class="flex items-center gap-1.5 text-xs text-muted-foreground {{ $class }}">
        <x-stars :value="$product['rating']['average']" star-class="size-3.5" />
        <span>({{ $product['rating']['count'] }})</span>
    </p>
@endif
