{{-- Native checkbox styled like the shadcn Checkbox. --}}
<input
    type="checkbox"
    data-slot="checkbox"
    {{ $attributes->twMerge("peer size-4 shrink-0 cursor-pointer appearance-none rounded-[4px] border border-input bg-card bg-center bg-no-repeat transition-colors outline-none checked:border-primary checked:bg-primary checked:bg-[url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='white' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M20 6 9 17l-5-5'/%3E%3C/svg%3E\")] checked:bg-[length:0.75rem] focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive") }}
>
