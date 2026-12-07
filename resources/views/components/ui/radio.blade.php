{{-- Native radio button styled like the shadcn RadioGroupItem. --}}
<input
    type="radio"
    data-slot="radio-group-item"
    {{ $attributes->twMerge('peer relative flex aspect-square size-4 shrink-0 cursor-pointer appearance-none rounded-full border border-input bg-card outline-none checked:border-primary checked:bg-primary-foreground checked:shadow-[inset_0_0_0_3px_var(--primary)] focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive') }}
>
