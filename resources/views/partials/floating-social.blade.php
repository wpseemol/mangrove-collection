{{-- Floating chat buttons (Messenger, WhatsApp) on every page; social page links live in the footer. --}}
@php
    $left = Site::setting('whatsapp_button_position') === 'left';
    $whatsapp = Site::setting('whatsapp_button_enabled') ? Site::whatsappUrl() : null;
    $messenger = Site::setting('messenger_button_enabled') ? Site::messengerUrl() : null;
    $tooltip = 'pointer-events-none absolute top-1/2 hidden -translate-y-1/2 rounded-full bg-white px-3 py-1.5 text-sm font-medium whitespace-nowrap text-foreground opacity-0 shadow-lg transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100 md:block '.($left ? 'left-full ml-3' : 'right-full mr-3');
@endphp

@if ($whatsapp || $messenger)
    <aside
        aria-label="Contact us"
        x-data
        x-bind:class="$store.scroll.hidden && 'max-md:translate-y-[calc(4rem+env(safe-area-inset-bottom))]'"
        @class([
            'transition-transform duration-300 ease-out motion-reduce:transition-none',
            'fixed z-30 flex flex-col items-center gap-2.5 md:bottom-6',
            $left ? 'left-4 md:left-6' : 'right-4 md:right-6',
            request()->routeIs('product.show') ? 'bottom-[calc(9.5rem+env(safe-area-inset-bottom))]' : 'bottom-[calc(5rem+env(safe-area-inset-bottom))]',
        ])
    >
        @if ($messenger)
            <a
                href="{{ $messenger }}"
                target="_blank"
                rel="noopener noreferrer"
                aria-label="Chat with us on Messenger"
                class="group relative flex size-12 items-center justify-center rounded-full bg-linear-to-br from-[#00b2ff] via-[#7a5cff] to-[#ff5c87] text-white shadow-lg shadow-black/20 transition-transform hover:scale-105 focus-visible:ring-4 focus-visible:ring-[#7a5cff]/40 focus-visible:outline-none md:size-13"
            >
                <x-social-icon name="messenger" class="size-6" />
                <span aria-hidden="true" class="{{ $tooltip }}">Message us</span>
            </a>
        @endif

        @if ($whatsapp)
            <a
                href="{{ $whatsapp }}"
                target="_blank"
                rel="noopener noreferrer"
                aria-label="Chat with us on WhatsApp"
                class="group relative flex size-13 items-center justify-center rounded-full bg-[#25d366] text-white shadow-lg shadow-black/20 transition-transform hover:scale-105 focus-visible:ring-4 focus-visible:ring-[#25d366]/40 focus-visible:outline-none md:size-14"
            >
                <span aria-hidden="true" class="absolute inset-0 rounded-full bg-[#25d366] opacity-60 motion-safe:animate-ping [animation-duration:2.5s]"></span>
                <x-social-icon name="whatsapp" class="relative size-6 md:size-7" />
                <span aria-hidden="true" class="{{ $tooltip }}">Chat with us</span>
            </a>
        @endif
    </aside>
@endif
