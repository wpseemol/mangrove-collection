@php
    $id = 'newsletter-'.$this->getId();
    $error = $errors->first('email');
@endphp

@if (! $block['enabled'])
    <div hidden></div>
@else
    <section aria-labelledby="{{ $id }}-title" class="relative z-10 bg-linear-to-b from-transparent from-50% to-forest to-50%">
        <div class="container">
            <div class="relative overflow-hidden rounded-3xl border bg-card px-6 py-8 shadow-2xl shadow-forest/15 sm:px-10 sm:py-10 lg:grid lg:grid-cols-[1fr_1.1fr] lg:items-center lg:gap-12 lg:px-14">
                <div class="pointer-events-none absolute -top-20 -left-16 size-56 rounded-full bg-brand/10 blur-3xl"></div>
                <div class="pointer-events-none absolute -right-16 -bottom-24 size-64 rounded-full bg-gold/15 blur-3xl"></div>

                <div class="relative flex items-start gap-4">
                    <span class="hidden size-12 shrink-0 items-center justify-center rounded-2xl bg-primary text-white shadow-lg shadow-primary/25 sm:flex">
                        <x-lucide-mail class="size-5" />
                    </span>
                    <div>
                        <h2 id="{{ $id }}-title" class="font-heading text-xl leading-tight font-semibold tracking-wide text-foreground uppercase sm:text-2xl">
                            {{ $block['title'] }}
                        </h2>
                        @if (filled($block['subtitle']))
                            <p class="mt-2 text-[15px] leading-relaxed text-pretty text-muted-foreground">{{ $block['subtitle'] }}</p>
                        @endif
                    </div>
                </div>

                <div class="relative mt-6 lg:mt-0" x-data="{ edited: false }">
                    @if ($subscribed)
                        <p role="status" class="flex items-center gap-3 rounded-2xl border border-brand/30 bg-brand/10 px-5 py-4 text-sm font-medium text-foreground">
                            <x-lucide-circle-check class="size-5 shrink-0 text-brand" />
                            {{ $block['success_message'] ?: 'Thanks for subscribing!' }}
                        </p>
                    @else
                        <form wire:submit="subscribe" x-on:submit="edited = false" novalidate class="flex flex-col gap-3 sm:flex-row">
                            <label for="{{ $id }}-email" class="sr-only">Email address</label>
                            <div class="relative flex-1">
                                <x-lucide-mail class="pointer-events-none absolute top-1/2 left-4 size-4 -translate-y-1/2 text-muted-foreground" />
                                <x-ui.input
                                    id="{{ $id }}-email"
                                    type="email"
                                    name="email"
                                    autocomplete="email"
                                    inputmode="email"
                                    maxlength="255"
                                    required
                                    wire:model="email"
                                    x-on:input="edited = true"
                                    placeholder="{{ $block['placeholder'] ?: 'Enter your email address' }}"
                                    :invalid="(bool) $error"
                                    aria-describedby="{{ $error ? $id.'-error' : (filled($block['note']) ? $id.'-note' : '') }}"
                                    class="h-12 rounded-full pl-11 text-[15px]"
                                />
                            </div>
                            <x-ui.button type="submit" size="lg" class="h-12 rounded-full px-7" wire:loading.attr="disabled" wire:target="subscribe">
                                <x-lucide-loader-circle class="animate-spin" wire:loading wire:target="subscribe" />
                                <x-lucide-send wire:loading.remove wire:target="subscribe" />
                                {{ $block['button_label'] ?: 'Subscribe' }}
                            </x-ui.button>
                        </form>
                    @endif

                    @if ($error)
                        <p id="{{ $id }}-error" role="alert" class="mt-2 pl-4 text-sm text-destructive" x-show="!edited">{{ $error }}</p>
                    @endif
                    @if (! $subscribed && filled($block['note']))
                        <p id="{{ $id }}-note" class="mt-2 pl-4 text-xs text-muted-foreground" @if ($error) x-show="edited" x-cloak @endif>{{ $block['note'] }}</p>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endif
