<p class="flex flex-wrap items-baseline gap-x-2 {{ $class }}">
    <span class="text-base font-semibold text-primary">{{ Site::price($price) }}</span>
    @if ($comparePrice && $price && $comparePrice > $price)
        <span class="text-xs text-muted-foreground line-through">{{ Site::price($comparePrice) }}</span>
    @endif
    @if (! empty($product['unit']))
        <span class="text-xs text-muted-foreground">/ {{ $product['unit'] }}</span>
    @endif
</p>
