@php
    $settings = Site::settings();
    $social = is_array($settings['social_links'] ?? null) ? $settings['social_links'] : [];
    $staff = (bool) auth()->user()?->isStaff();
    $payments = app(\App\Services\PaymentService::class)->availableMethods()->map(fn (array $option) => $option['method']->value);

    $socials = array_values(array_filter([
        filled($social['facebook'] ?? null) ? ['href' => $social['facebook'], 'label' => 'Facebook', 'icon' => 'facebook'] : null,
        filled($social['instagram'] ?? null) ? ['href' => $social['instagram'], 'label' => 'Instagram', 'icon' => 'instagram'] : null,
        filled($social['twitter'] ?? null) ? ['href' => $social['twitter'], 'label' => 'Twitter', 'icon' => 'twitter'] : null,
        filled($social['youtube'] ?? null) ? ['href' => $social['youtube'], 'label' => 'YouTube', 'icon' => 'youtube'] : null,
        filled($social['linkedin'] ?? null) ? ['href' => $social['linkedin'], 'label' => 'LinkedIn', 'icon' => 'linkedin'] : null,
        Site::whatsappUrl() ? ['href' => Site::whatsappUrl(), 'label' => 'WhatsApp', 'icon' => 'whatsapp'] : null,
    ]));

    $contacts = array_values(array_filter([
        filled($settings['contact_phone'] ?? null) ? ['type' => 'phone', 'icon' => 'phone', 'value' => $settings['contact_phone']] : null,
        filled($settings['contact_email'] ?? null) ? ['type' => 'email', 'icon' => 'mail', 'value' => $settings['contact_email']] : null,
        filled($settings['contact_address'] ?? null) ? ['type' => 'address', 'icon' => 'map-pin', 'value' => $settings['contact_address']] : null,
    ]));

    $columns = [
        'Shop' => [
            ['href' => route('shop'), 'label' => 'All products'],
            ['href' => route('categories'), 'label' => 'Categories'],
            ['href' => route('offers'), 'label' => 'Offers'],
            ['href' => route('track-order'), 'label' => 'Track order'],
        ],
        'Company' => [
            ['href' => route('about'), 'label' => 'Our story'],
            ['href' => route('blog'), 'label' => 'Blog'],
            ['href' => route('contact'), 'label' => 'Contact us'],
            ['href' => route('privacy'), 'label' => 'Privacy policy'],
            ['href' => route('terms'), 'label' => 'Terms of service'],
        ],
        // Admins and managers have no customer account; the dashboard replaces it.
        'Account' => $staff
            ? [
                ['href' => route('dashboard'), 'label' => 'Dashboard', 'external' => true],
                ['href' => route('cart'), 'label' => 'Cart'],
            ]
            : [
                ['href' => route('account'), 'label' => 'My account'],
                ['href' => route('account.orders'), 'label' => 'My orders'],
                ['href' => route('cart'), 'label' => 'Cart'],
                ['href' => route('login'), 'label' => 'Sign in / Register'],
            ],
    ];
@endphp

<footer class="bg-forest text-white">
    <div class="container grid gap-12 py-16 lg:grid-cols-[1.4fr_repeat(3,1fr)]">
        <div class="max-w-sm space-y-5">
            <x-logo tone="light" />
            <p class="text-sm leading-relaxed text-white/70">
                {{ ($settings['site_tagline'] ?? null) ?: 'Fresh fish, crab, prawn and pure honey — collected directly from the heart of the Sundarbans and delivered to your door.' }}
            </p>
            @if ($contacts)
                <ul class="space-y-2.5 text-sm text-white/80">
                    @foreach ($contacts as $contact)
                        <li class="flex items-start gap-2.5">
                            <x-dynamic-component :component="'lucide-'.$contact['icon']" class="mt-0.5 size-4 shrink-0 text-brand" />
                            @if ($contact['type'] === 'phone')
                                <button
                                    type="button"
                                    class="text-left hover:text-white"
                                    title="Copy phone number"
                                    aria-label="Copy phone number"
                                    x-data="{
                                        copied: false,
                                        timer: null,
                                        async copy() {
                                            try {
                                                await navigator.clipboard.writeText(@js($contact['value']))
                                                this.copied = true
                                                clearTimeout(this.timer)
                                                this.timer = setTimeout(() => (this.copied = false), 1800)
                                            } catch {
                                                window.toast?.error(`Couldn't copy. Please copy it manually.`)
                                            }
                                        },
                                    }"
                                    x-on:click="copy()"
                                >
                                    <span x-show="!copied">{{ $contact['value'] }}</span>
                                    <span x-show="copied" x-cloak class="text-brand">Copied!</span>
                                </button>
                            @elseif ($contact['type'] === 'email')
                                <div
                                    class="relative"
                                    x-data="{
                                        open: false,
                                        copied: false,
                                        timer: null,
                                        async copy() {
                                            try {
                                                await navigator.clipboard.writeText(@js($contact['value']))
                                                this.copied = true
                                                this.open = false
                                                clearTimeout(this.timer)
                                                this.timer = setTimeout(() => (this.copied = false), 1800)
                                            } catch {
                                                window.toast?.error(`Couldn't copy. Please copy it manually.`)
                                            }
                                        },
                                    }"
                                >
                                    <button
                                        type="button"
                                        class="text-left hover:text-white"
                                        title="Email options"
                                        aria-label="Email options"
                                        aria-haspopup="menu"
                                        x-bind:aria-expanded="open.toString()"
                                        x-on:click="open = !open"
                                    >
                                        <span x-show="!copied">{{ $contact['value'] }}</span>
                                        <span x-show="copied" x-cloak class="text-brand">Copied!</span>
                                    </button>
                                    <div
                                        x-show="open"
                                        x-cloak
                                        x-on:click.outside="open = false"
                                        x-on:keydown.escape.window="open = false"
                                        role="menu"
                                        class="absolute bottom-full left-0 z-20 mb-2 min-w-44 overflow-hidden rounded-lg border border-white/15 bg-forest shadow-lg shadow-black/30"
                                    >
                                        <a
                                            href="mailto:{{ $contact['value'] }}"
                                            role="menuitem"
                                            class="flex items-center gap-2 px-3 py-2 text-sm text-white/85 transition-colors hover:bg-white/10 hover:text-white"
                                            x-on:click="open = false"
                                        >
                                            <x-lucide-mail class="size-3.5 shrink-0 text-brand" />
                                            Open email
                                        </a>
                                        <button
                                            type="button"
                                            role="menuitem"
                                            class="flex w-full items-center gap-2 px-3 py-2 text-left text-sm text-white/85 transition-colors hover:bg-white/10 hover:text-white"
                                            x-on:click="copy()"
                                        >
                                            <x-lucide-copy class="size-3.5 shrink-0 text-brand" />
                                            Copy email
                                        </button>
                                    </div>
                                </div>
                            @else
                                <span>{{ $contact['value'] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
            @if ($socials)
                <div class="flex gap-2">
                    @foreach ($socials as $item)
                        <a
                            href="{{ $item['href'] }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="{{ $item['label'] }}"
                            class="flex size-9 items-center justify-center rounded-full bg-white/10 text-white/90 transition-colors hover:bg-brand hover:text-white"
                        >
                            <x-social-icon :name="$item['icon']" class="size-4" />
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        @foreach ($columns as $title => $links)
            <div>
                <h3 class="mb-4 text-sm font-semibold text-white">{{ $title }}</h3>
                <ul class="space-y-3">
                    @foreach ($links as $link)
                        <li>
                            <a href="{{ $link['href'] }}" @unless ($link['external'] ?? false) wire:navigate @endunless class="text-sm text-white/65 transition-colors hover:text-white">{{ $link['label'] }}</a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </div>

    <div class="border-t border-white/10">
        <div class="container flex flex-col items-center justify-between gap-4 py-6 text-xs text-white/55 sm:flex-row">
            <p class="flex flex-wrap items-center justify-center gap-x-3 gap-y-1">
                <span>© {{ now()->year }} {{ Site::name() }}. All rights reserved.</span>
                <a
                    href="{{ $staff ? route('dashboard') : route('dashboard', ['path' => 'login']) }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1 text-white/55 transition-colors hover:text-white"
                >
                    <x-lucide-layout-dashboard class="size-3.5" />
                    {{ $staff ? 'Open dashboard' : 'Admin login' }}
                </a>
            </p>
            @if ($payments->isNotEmpty())
                <div class="flex flex-wrap items-center justify-center gap-2">
                    <span class="mr-1">We accept</span>
                    @foreach ($payments as $method)
                        <span class="rounded-md border border-white/15 bg-white/5 px-2.5 py-1 font-medium text-white/80">{{ Format::paymentMethod($method) }}</span>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</footer>
