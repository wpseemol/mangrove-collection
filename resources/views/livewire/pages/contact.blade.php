@use('App\Livewire\Pages\Contact')
@use('App\Support\CmsContent')

@php
    ['hero' => $hero, 'form' => $form, 'hours' => $hours, 'social' => $social, 'map' => $map, 'faq' => $faq] = $content;
    $whatsapp = $settings['whatsapp_number'] ?? null;
    $email = $settings['contact_email'] ?? null;
    $address = $settings['contact_address'] ?? null;

    $hourItems = array_values(array_filter($hours['items'], fn ($item) => trim($item['days']) !== '' || trim($item['hours']) !== ''));
    $showHours = $hours['enabled'] && (count($hourItems) > 0 || $hours['note']);

    $socials = array_values(array_filter([
        ['key' => 'facebook', 'label' => 'Facebook', 'class' => 'hover:bg-[#1877f2]'],
        ['key' => 'instagram', 'label' => 'Instagram', 'class' => 'hover:bg-[#e1306c]'],
        ['key' => 'youtube', 'label' => 'YouTube', 'class' => 'hover:bg-[#ff0000]'],
        ['key' => 'linkedin', 'label' => 'LinkedIn', 'class' => 'hover:bg-[#0a66c2]'],
        ['key' => 'twitter', 'label' => 'X (Twitter)', 'class' => 'hover:bg-black'],
    ], fn ($item) => filled($settings['social_links'][$item['key']] ?? null)));
    $showSocial = $social['enabled'] && count($socials) > 0;

    $mapEmbed = CmsContent::isMapEmbed($map['embed_url']) ? trim($map['embed_url']) : null;
    $directions = trim($map['directions_url']) ?: ($address ? Contact::mapsSearch($address) : '');
    $showMap = $map['enabled'] && ($mapEmbed || $directions);

    $faqItems = array_values(array_filter($faq['items'], fn ($item) => trim($item['question']) !== '' && trim($item['answer']) !== ''));
@endphp

<div class="pb-4">
    {{-- Hero --}}
    <section class="relative overflow-hidden bg-linear-to-br from-[#0d4a36] via-[#0d4a36] to-forest text-white">
        <div class="pointer-events-none absolute -top-32 -right-24 size-96 rounded-full bg-brand/25 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-40 left-1/4 size-96 rounded-full bg-gold/15 blur-3xl"></div>
        <x-lucide-message-square-text aria-hidden="true" class="pointer-events-none absolute top-1/2 right-[8%] hidden size-64 -translate-y-1/2 rotate-6 text-white/[0.06] lg:block" stroke-width="1" />

        <div class="relative container pb-28 md:pb-36">
            <x-breadcrumb :items="[['label' => $title]]" class="text-white/70 [&_a]:text-white/70 [&_a:hover]:text-white [&_[aria-current=page]]:text-white" />
            <div class="max-w-2xl pt-6 md:pt-10">
                @if ($hero['eyebrow'])
                    <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-medium tracking-wide text-white/90 ring-1 ring-white/15">
                        <x-lucide-sparkles class="size-3.5 text-gold" /> {{ $hero['eyebrow'] }}
                    </p>
                @endif
                <h1 class="font-heading mt-5 text-4xl leading-[1.08] font-semibold tracking-tight text-balance md:text-5xl lg:text-6xl">
                    {{ $hero['title'] ?: $title }}
                    @if ($hero['highlight'])
                        <span class="text-gold">{{ $hero['highlight'] }}</span>
                    @endif
                </h1>
                @if ($hero['description'])
                    <p class="mt-5 max-w-xl text-base leading-relaxed text-pretty text-white/80 md:text-lg">{{ $hero['description'] }}</p>
                @endif
            </div>
        </div>
    </section>

    {{-- Channels --}}
    @if (count($channels) > 0)
        <div class="relative z-10 container -mt-16 md:-mt-20">
            <ul @class(['grid gap-4 sm:grid-cols-2', 'lg:grid-cols-4' => count($channels) >= 4, 'lg:grid-cols-3' => count($channels) === 3])>
                @foreach ($channels as $channel)
                    @php
                        $channelCardClass = 'group flex h-full w-full gap-4 rounded-2xl border bg-card p-5 text-left shadow-xl shadow-black/5 transition-all duration-300 hover:-translate-y-1 hover:border-primary/30 hover:shadow-forest/10 sm:flex-col sm:gap-0 sm:p-6';
                    @endphp
                    <li wire:key="channel-{{ $channel['key'] }}" @class(['relative' => in_array($channel['key'], ['phone', 'email'], true)])>
                        @if ($channel['key'] === 'phone')
                            <x-contact.copy-phone :value="$channel['value']" :copied-class="'text-primary'" class="{{ $channelCardClass }}">
                                <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl shadow-lg transition-transform duration-300 group-hover:scale-110 group-hover:-rotate-6 {{ $channel['accent'] }}">
                                    <x-lucide-phone class="size-5" />
                                </span>
                                <span class="flex min-w-0 flex-1 flex-col sm:mt-5">
                                    <span class="text-xs font-semibold tracking-[0.15em] text-muted-foreground uppercase">{{ $channel['label'] }}</span>
                                    <span class="mt-1 font-semibold break-words text-foreground">
                                        <span x-show="!copied">{{ $channel['value'] }}</span>
                                        <span x-show="copied" x-cloak class="text-primary">Copied!</span>
                                    </span>
                                    @if ($channel['note'])
                                        <span class="mt-1 text-sm text-muted-foreground">{{ $channel['note'] }}</span>
                                    @endif
                                    <span class="mt-auto inline-flex items-center gap-1 pt-3 text-sm font-medium text-primary sm:pt-4">
                                        <span x-text="copied ? 'Copied!' : @js($channel['action'])">{{ $channel['action'] }}</span>
                                        <x-lucide-copy class="size-4" x-show="!copied" />
                                        <x-lucide-check class="size-4" x-show="copied" x-cloak />
                                    </span>
                                </span>
                            </x-contact.copy-phone>
                        @elseif ($channel['key'] === 'email')
                            <x-contact.email-menu :value="$channel['value']" tone="light" placement="bottom" class="h-full [&_button]:h-full [&_button]:w-full">
                                <span class="{{ $channelCardClass }}">
                                    <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl shadow-lg transition-transform duration-300 group-hover:scale-110 group-hover:-rotate-6 {{ $channel['accent'] }}">
                                        <x-lucide-mail class="size-5" />
                                    </span>
                                    <span class="flex min-w-0 flex-1 flex-col sm:mt-5">
                                        <span class="text-xs font-semibold tracking-[0.15em] text-muted-foreground uppercase">{{ $channel['label'] }}</span>
                                        <span class="mt-1 font-semibold break-words text-foreground">
                                            <span x-show="!copied">{{ $channel['value'] }}</span>
                                            <span x-show="copied" x-cloak class="text-primary">Copied!</span>
                                        </span>
                                        @if ($channel['note'])
                                            <span class="mt-1 text-sm text-muted-foreground">{{ $channel['note'] }}</span>
                                        @endif
                                        <span class="mt-auto inline-flex items-center gap-1 pt-3 text-sm font-medium text-primary sm:pt-4">
                                            <span x-text="copied ? 'Copied!' : @js($channel['action'])">{{ $channel['action'] }}</span>
                                            <x-lucide-arrow-up-right class="size-4 transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5" x-show="!copied" />
                                            <x-lucide-check class="size-4" x-show="copied" x-cloak />
                                        </span>
                                    </span>
                                </span>
                            </x-contact.email-menu>
                        @else
                            <a
                                href="{{ $channel['href'] }}"
                                @if ($channel['external']) target="_blank" rel="noopener noreferrer" @endif
                                class="{{ $channelCardClass }}"
                            >
                                <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl shadow-lg transition-transform duration-300 group-hover:scale-110 group-hover:-rotate-6 {{ $channel['accent'] }}">
                                    @switch($channel['key'])
                                        @case('whatsapp') <x-cms.social-icon name="whatsapp" class="size-5" /> @break
                                        @default <x-lucide-map-pin class="size-5" />
                                    @endswitch
                                </span>
                                <span class="flex min-w-0 flex-1 flex-col sm:mt-5">
                                    <span class="text-xs font-semibold tracking-[0.15em] text-muted-foreground uppercase">{{ $channel['label'] }}</span>
                                    <span class="mt-1 font-semibold break-words text-foreground">{{ $channel['value'] }}</span>
                                    @if ($channel['note'])
                                        <span class="mt-1 text-sm text-muted-foreground">{{ $channel['note'] }}</span>
                                    @endif
                                    <span class="mt-auto inline-flex items-center gap-1 pt-3 text-sm font-medium text-primary sm:pt-4">
                                        {{ $channel['action'] }} <x-lucide-arrow-up-right class="size-4 transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5" />
                                    </span>
                                </span>
                            </a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="container mt-16 md:mt-20">
        <div class="grid items-start gap-6 lg:grid-cols-5 lg:gap-8">
            {{-- Message form --}}
            @if ($hasForm)
                <div class="lg:col-span-3">
                    <div class="relative overflow-hidden rounded-3xl border bg-card p-6 shadow-xl shadow-black/5 sm:p-8 lg:p-10">
                        <div class="pointer-events-none absolute -top-24 -right-24 size-56 rounded-full bg-primary/5"></div>
                        <div class="relative" x-data="contactForm({ siteName: @js($settings['site_name'] ?? null), whatsapp: @js($whatsapp), email: @js($email) })">
                            @if ($form['eyebrow'])
                                <p class="mb-2 text-xs font-semibold tracking-[0.2em] text-gold uppercase">{{ $form['eyebrow'] }}</p>
                            @endif
                            @if ($form['title'])
                                <h2 class="font-heading text-2xl leading-tight font-semibold tracking-tight text-foreground md:text-3xl">{{ $form['title'] }}</h2>
                            @endif
                            @if ($form['description'])
                                <p class="mt-3 text-[15px] leading-relaxed text-muted-foreground">{{ $form['description'] }}</p>
                            @endif

                            <form x-on:submit.prevent="submit($event)" novalidate class="mt-8 grid gap-5 sm:grid-cols-2">
                                <div class="space-y-2">
                                    <x-ui.label for="contact-name">Your name</x-ui.label>
                                    <x-ui.input id="contact-name" x-bind:value="draft.name" x-on:input="set('name', $event.target.value)" autocomplete="name" maxlength="100" x-bind:aria-invalid="errors.name ? 'true' : null" class="h-11" />
                                    <p x-show="errors.name" x-text="errors.name" x-cloak class="text-xs text-destructive"></p>
                                </div>
                                <div class="space-y-2">
                                    <x-ui.label for="contact-phone">Phone <span class="font-normal text-muted-foreground">(optional)</span></x-ui.label>
                                    <x-ui.input id="contact-phone" type="tel" inputmode="tel" x-bind:value="draft.phone" x-on:input="set('phone', $event.target.value)" autocomplete="tel" placeholder="01712345678" maxlength="20" x-bind:aria-invalid="errors.phone ? 'true' : null" class="h-11" />
                                    <p x-show="errors.phone" x-text="errors.phone" x-cloak class="text-xs text-destructive"></p>
                                </div>

                                @if (count($form['topics']) > 0)
                                    <fieldset class="sm:col-span-2">
                                        <legend class="mb-2 text-sm font-medium text-foreground">What is it about?</legend>
                                        <div class="flex flex-wrap gap-2">
                                            @foreach ($form['topics'] as $topic)
                                                <button
                                                    type="button"
                                                    wire:key="topic-{{ $loop->index }}"
                                                    x-on:click="toggleTopic(@js($topic))"
                                                    x-bind:aria-pressed="draft.topic === @js($topic) ? 'true' : 'false'"
                                                    aria-pressed="false"
                                                    class="rounded-full border bg-background px-4 py-1.5 text-sm text-muted-foreground transition-colors hover:border-primary/40 hover:text-foreground aria-pressed:border-primary aria-pressed:bg-primary aria-pressed:text-white aria-pressed:shadow-md aria-pressed:shadow-primary/20 aria-pressed:hover:text-white"
                                                >{{ $topic }}</button>
                                            @endforeach
                                        </div>
                                    </fieldset>
                                @endif

                                <div class="space-y-2 sm:col-span-2">
                                    <x-ui.label for="contact-message">Message</x-ui.label>
                                    <x-ui.textarea
                                        id="contact-message"
                                        x-bind:value="draft.message"
                                        x-on:input="set('message', $event.target.value)"
                                        rows="5"
                                        maxlength="2000"
                                        placeholder="Your order number, the product you're asking about, or anything else we should know."
                                        x-bind:aria-invalid="errors.message ? 'true' : null"
                                        class="resize-y"
                                    />
                                    <p x-show="errors.message" x-text="errors.message" x-cloak class="text-xs text-destructive"></p>
                                </div>

                                <div class="flex flex-col gap-3 sm:col-span-2 sm:flex-row sm:items-center">
                                    @if ($whatsapp)
                                        <x-ui.button type="submit" name="via" value="whatsapp" size="lg" class="rounded-full bg-[#25d366] text-white hover:bg-[#25d366]/90">
                                            <x-cms.social-icon name="whatsapp" class="size-4" /> {{ $form['whatsapp_label'] ?: 'Send on WhatsApp' }}
                                        </x-ui.button>
                                    @endif
                                    @if ($email)
                                        <x-ui.button type="submit" name="via" value="email" size="lg" :variant="$whatsapp ? 'outline' : 'default'" class="rounded-full">
                                            <x-lucide-send /> {{ $form['email_label'] ?: 'Send by email' }}
                                        </x-ui.button>
                                    @endif
                                </div>
                                @if ($form['note'])
                                    <p class="flex items-center gap-1.5 text-xs text-muted-foreground sm:col-span-2">
                                        <x-lucide-shield-check class="size-3.5 text-primary" /> {{ $form['note'] }}
                                    </p>
                                @endif
                            </form>
                        </div>
                    </div>
                </div>
            @endif

            <aside @class(['grid gap-6 empty:hidden', 'lg:sticky lg:top-32 lg:col-span-2' => $hasForm, 'md:grid-cols-2 lg:col-span-5 lg:grid-cols-3' => ! $hasForm])>
                @if ($showHours)
                    <x-cms.side-card icon="clock" :title="$hours['title'] ?: 'Opening hours'">
                        @if (count($hourItems) > 0)
                            <dl class="divide-y divide-dashed">
                                @foreach ($hourItems as $item)
                                    <div wire:key="hours-{{ $loop->index }}" class="flex items-baseline justify-between gap-4 py-2.5 first:pt-0 last:pb-0">
                                        <dt class="text-sm text-muted-foreground">{{ $item['days'] }}</dt>
                                        <dd class="text-right text-sm font-semibold text-foreground tabular-nums">{{ $item['hours'] }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endif
                        @if ($hours['note'])
                            <p class="mt-4 rounded-xl bg-secondary/60 px-3 py-2 text-xs text-muted-foreground">{{ $hours['note'] }}</p>
                        @endif
                    </x-cms.side-card>
                @endif

                @if ($showSocial)
                    <x-cms.side-card icon="sparkles" :title="$social['title'] ?: 'Follow us'">
                        @if ($social['text'])
                            <p class="text-sm leading-relaxed text-muted-foreground">{{ $social['text'] }}</p>
                        @endif
                        <div class="mt-4 flex flex-wrap gap-2">
                            @foreach ($socials as $item)
                                <a
                                    wire:key="social-{{ $item['key'] }}"
                                    href="{{ $settings['social_links'][$item['key']] }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    aria-label="{{ $item['label'] }}"
                                    title="{{ $item['label'] }}"
                                    class="flex size-11 items-center justify-center rounded-xl border bg-background text-foreground transition-all hover:-translate-y-0.5 hover:border-transparent hover:text-white {{ $item['class'] }}"
                                >
                                    <x-cms.social-icon :name="$item['key']" class="size-5" />
                                </a>
                            @endforeach
                        </div>
                    </x-cms.side-card>
                @endif

                @if ($showMap)
                    <section class="overflow-hidden rounded-3xl border bg-card">
                        @if ($mapEmbed)
                            <iframe src="{{ $mapEmbed }}" title="{{ $map['title'] ?: 'Map' }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" class="block aspect-[4/3] w-full border-0 grayscale-[30%]" allowfullscreen></iframe>
                        @endif
                        <div class="flex items-center justify-between gap-3 p-5">
                            <div class="min-w-0">
                                <h2 class="font-heading text-base font-semibold text-foreground">{{ $map['title'] ?: 'Find us' }}</h2>
                                @if ($address)
                                    <p class="truncate text-sm text-muted-foreground">{{ $address }}</p>
                                @endif
                            </div>
                            @if ($directions)
                                <x-ui.button :href="$directions" target="_blank" rel="noopener noreferrer" size="sm" variant="outline" class="shrink-0 rounded-full">
                                    <x-lucide-navigation /> Directions
                                </x-ui.button>
                            @endif
                        </div>
                    </section>
                @endif
            </aside>
        </div>
    </div>

    {{-- FAQ --}}
    @if ($faq['enabled'] && count($faqItems) > 0)
        <section class="mt-24 bg-surface py-20 md:mt-28">
            <div class="container">
                <x-page-section-heading :eyebrow="$faq['eyebrow']" :title="$faq['title']" :subtitle="$faq['subtitle']" />
                <div class="mx-auto flex w-full max-w-3xl flex-col gap-3" x-data="{ open: 0 }">
                    @foreach ($faqItems as $index => $item)
                        <div wire:key="faq-{{ $index }}" class="rounded-2xl border bg-card px-5 not-last:border-b" x-bind:class="open === {{ $index }} && 'shadow-lg shadow-black/5'">
                            <h3 class="flex">
                                <button
                                    type="button"
                                    id="faq-trigger-{{ $index }}"
                                    aria-controls="faq-content-{{ $index }}"
                                    x-on:click="open = open === {{ $index }} ? null : {{ $index }}"
                                    x-bind:aria-expanded="open === {{ $index }} ? 'true' : 'false'"
                                    aria-expanded="{{ $index === 0 ? 'true' : 'false' }}"
                                    class="group/accordion-trigger relative flex flex-1 items-start justify-between rounded-lg border border-transparent py-4 text-left text-base font-semibold text-foreground transition-all outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                                >
                                    {{ $item['question'] }}
                                    <x-lucide-chevron-down class="pointer-events-none ml-auto size-4 shrink-0 text-muted-foreground group-aria-expanded/accordion-trigger:hidden" />
                                    <x-lucide-chevron-up class="pointer-events-none ml-auto hidden size-4 shrink-0 text-muted-foreground group-aria-expanded/accordion-trigger:inline" />
                                </button>
                            </h3>
                            <div id="faq-content-{{ $index }}" role="region" aria-labelledby="faq-trigger-{{ $index }}" x-show="open === {{ $index }}" x-collapse @if ($index !== 0) style="display: none" @endif class="overflow-hidden text-sm">
                                <div class="pt-0 pb-5 [&_a]:underline [&_a]:underline-offset-3 [&_a]:hover:text-foreground [&_p:not(:last-child)]:mb-4">
                                    <x-cms.rich-text
                                        :text="$item['answer']"
                                        class="text-[15px] leading-relaxed text-muted-foreground"
                                        strong-class="font-semibold text-foreground"
                                        link-class="font-medium text-primary underline decoration-primary/30 underline-offset-4 hover:decoration-primary"
                                    />
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</div>
