@props(['url', 'title', 'signedIn' => false, 'loginUrl'])

@if (! $signedIn)
    <x-ui.button variant="outline" class="rounded-full" :href="$loginUrl" wire:navigate title="Sign in to share">
        <x-lucide-share-2 /> Share
    </x-ui.button>
@else
    <div
        class="flex items-center gap-1.5"
        x-data="{
            copied: false,
            nativeShare: 'share' in navigator,
            async copy() {
                try {
                    await navigator.clipboard.writeText(@js($url))
                    this.copied = true
                    setTimeout(() => (this.copied = false), 2000)
                } catch {
                    window.toast.error('Couldn\'t copy the link.')
                }
            },
        }"
    >
        <template x-if="nativeShare">
            <x-ui.button variant="outline" size="icon" class="rounded-full sm:hidden" aria-label="Share" x-on:click="navigator.share({ title: {{ Js::from($title) }}, url: {{ Js::from($url) }} }).catch(() => {})">
                <x-lucide-share-2 />
            </x-ui.button>
        </template>
        <x-ui.button variant="outline" size="icon" class="rounded-full" href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode($url) }}" target="_blank" rel="noopener noreferrer" aria-label="Share on Facebook">
            <x-cms.social-icon name="facebook" class="size-4" />
        </x-ui.button>
        <x-ui.button variant="outline" size="icon" class="rounded-full" href="https://wa.me/?text={{ rawurlencode($title.' '.$url) }}" target="_blank" rel="noopener noreferrer" aria-label="Share on WhatsApp">
            <x-cms.social-icon name="whatsapp" class="size-4" />
        </x-ui.button>
        <x-ui.button variant="outline" size="icon" class="rounded-full" x-on:click="copy()" x-bind:aria-label="copied ? 'Link copied' : 'Copy link'" aria-label="Copy link">
            <x-lucide-check class="text-primary" x-show="copied" x-cloak />
            <x-lucide-link-2 x-show="! copied" />
        </x-ui.button>
    </div>
@endif
