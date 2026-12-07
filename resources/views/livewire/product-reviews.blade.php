@php
    $ownReview = ($buyer['status'] ?? null) === 'already_reviewed' ? $buyer['review'] : null;
    $title = ! $buyer ? 'Write a review' : ($ownReview ? ($editing ? 'Edit your review' : 'Your review') : 'Write a review');
    $user = auth()->user();
    $total = count($keepImages) + count($photos);
    $maxImages = App\Services\ReviewService::MAX_IMAGES;
    $arrow = 'absolute top-1/2 flex size-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/85 text-foreground hover:bg-white';
@endphp

<section id="reviews" class="mt-14 scroll-mt-28 rounded-3xl border bg-card p-5 md:mt-16 md:p-10"
    x-data="{
        open: $wire.entangle('showDialog'),
        viewer: null,
        go(step) {
            const count = this.viewer?.images.length ?? 0;
            if (count) this.viewer = { ...this.viewer, index: (this.viewer.index + step + count) % count };
        },
    }"
    @if ($autoOpen)
        x-init="
            $nextTick(() => $el.scrollIntoView({ behavior: 'smooth', block: 'start' }));
            try {
                const contact = sessionStorage.getItem('mc-review-contact');
                if (contact) { $wire.contact = contact; sessionStorage.removeItem('mc-review-contact'); }
            } catch (e) {}
        "
    @endif
>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h2 class="font-heading text-2xl font-semibold text-foreground">Customer reviews</h2>
            <p class="mt-1 text-sm text-muted-foreground">Every review comes from a customer who received this product.</p>
        </div>
        <x-ui.button :variant="$ownReview ? 'outline' : 'default'" wire:click="openDialog({{ $ownReview ? 'true' : 'false' }})">
            @if ($ownReview)
                <x-lucide-pencil class="size-4" /> Edit your review
            @else
                <x-lucide-star class="size-4" /> Write a review
            @endif
        </x-ui.button>
    </div>

    @if ($summary['count'] === 0)
        <div class="flex flex-col items-center gap-3 rounded-2xl border border-dashed px-6 py-12 text-center">
            <x-lucide-message-square-text class="size-10 text-muted-foreground/50" />
            <p class="font-medium text-foreground">No reviews yet</p>
            <p class="max-w-sm text-sm text-muted-foreground">Bought this product? Share your experience and help other shoppers decide.</p>
            <x-ui.button variant="outline" class="mt-2" wire:click="openDialog">Be the first to review</x-ui.button>
        </div>
    @else
        <div class="grid gap-8 md:grid-cols-[260px_1fr] lg:gap-12">
            <x-product.rating-summary :summary="$summary" :active-rating="$activeRating" />

            <div class="min-w-0">
                <div class="mb-4 flex flex-wrap items-center gap-2">
                    <x-product.filter-chip :active="! $filtered" wire:click="clearFilters">All ({{ $summary['count'] }})</x-product.filter-chip>
                    @if ($summary['with_photos'] > 0)
                        <x-product.filter-chip :active="$withPhotos" wire:click="togglePhotos">
                            <x-lucide-camera class="size-3.5" /> With photos ({{ $summary['with_photos'] }})
                        </x-product.filter-chip>
                    @endif
                    @if ($activeRating)
                        <x-product.filter-chip active wire:click="setRatingFilter(null)">{{ $activeRating }} star · clear</x-product.filter-chip>
                    @endif
                    <div class="ml-auto w-40">
                        <x-ui.select wire:model.live="sort" aria-label="Sort reviews" class="h-9">
                            @foreach ($sorts as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </x-ui.select>
                    </div>
                </div>

                @if ($reviews['data'] === [])
                    <p class="rounded-2xl border border-dashed px-6 py-10 text-center text-sm text-muted-foreground">No reviews match this filter.</p>
                @else
                    <ul class="divide-y">
                        @foreach ($reviews['data'] as $review)
                            <x-product.review-item :review="$review" :own="$review['id'] === ($ownReview['id'] ?? null)" wire:key="review-{{ $review['id'] }}" />
                        @endforeach
                    </ul>
                @endif

                <x-pagination :page="$reviews['meta']['current_page']" :last-page="$reviews['meta']['last_page']" :page-name="App\Livewire\ProductReviews::PAGE_NAME" />
            </div>
        </div>
    @endif

    {{-- Verified-buyer review flow: one phone-or-email check, then write, edit or delete. --}}
    <x-ui.dialog model="open" class="max-h-[92dvh] overflow-y-auto sm:max-w-lg">
        <div data-slot="dialog-header" class="flex flex-col gap-2 pr-8">
            <h2 class="font-heading text-lg leading-none font-medium">{{ $title }}</h2>
            <div class="flex items-center gap-3 pt-1 text-sm text-muted-foreground">
                <span class="relative size-10 shrink-0 overflow-hidden rounded-lg border bg-muted">
                    <x-remote-image :src="$product->thumbnail" alt="" sizes="40px" />
                </span>
                <span class="line-clamp-2 font-bangla text-foreground/80">{{ $product->name }}</span>
            </div>
        </div>

        @if (! $buyer)
            <div class="space-y-4" wire:key="review-check" x-data="{ pending: null }">
                <p class="flex gap-2.5 text-sm text-muted-foreground">
                    <x-lucide-shield-check class="mt-0.5 size-4 shrink-0 text-primary" />
                    Only customers who received this product can review it. Enter the phone number or email you used when ordering — no password or code
                    needed.
                </p>

                @if ($user)
                    <x-ui.button variant="outline" class="h-11 w-full" x-bind:disabled="pending !== null"
                        x-on:click="pending = 'user'; $wire.verify(true).finally(() => pending = null)">
                        <x-lucide-loader-2 class="size-4 animate-spin" x-show="pending === 'user'" x-cloak />
                        Continue as {{ $user->name }}
                    </x-ui.button>
                    <div class="flex items-center gap-3 text-xs text-muted-foreground">
                        <span class="h-px flex-1 bg-border"></span> or use a phone number / email <span class="h-px flex-1 bg-border"></span>
                    </div>
                @endif

                <form novalidate class="space-y-2" x-on:submit.prevent="pending = 'contact'; $wire.verify().finally(() => pending = null)">
                    <label for="review-contact" class="text-sm font-medium text-foreground">Phone number or email</label>
                    <div class="flex gap-2">
                        <x-ui.input id="review-contact" wire:model="contact" placeholder="01712345678 or you@example.com" autocomplete="on" maxlength="255"
                            :autofocus="! $user" :invalid="$errors->has('contact')" class="h-11"
                            x-on:input="$refs.contactError?.classList.add('hidden')"
                            :aria-describedby="$errors->has('contact') ? 'review-contact-error' : null" />
                        <x-ui.button type="submit" class="h-11 px-5" x-bind:disabled="pending !== null">
                            <x-lucide-loader-2 class="size-4 animate-spin" x-show="pending === 'contact'" x-cloak />
                            Check
                        </x-ui.button>
                    </div>
                    @error('contact')
                        <p id="review-contact-error" x-ref="contactError" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </form>

                @if ($checkResult)
                    <x-ui.alert>
                        <x-slot:icon>
                            @if ($checkResult['status'] === 'not_delivered')
                                <x-lucide-truck class="size-4" />
                            @else
                                <x-lucide-package-search class="size-4" />
                            @endif
                        </x-slot:icon>
                        {{ $checkResult['message'] }}
                    </x-ui.alert>
                @endif
            </div>
        @elseif ($ownReview && ! $editing)
            <div class="space-y-4" wire:key="own-review" x-data="{ confirming: false }">
                @if ($ownReview['status'] === 'hidden')
                    <x-ui.alert>
                        <x-slot:icon><x-lucide-eye-off class="size-4" /></x-slot:icon>
                        Our team has hidden this review from the product page. You can edit or delete it.
                    </x-ui.alert>
                @endif

                <div class="space-y-3 rounded-xl border bg-surface/50 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <x-stars :value="$ownReview['rating']" />
                        <span class="text-xs text-muted-foreground">
                            {{ Format::date($ownReview['created_at']) }}@if ($ownReview['edited_at']) · edited @endif
                        </span>
                    </div>
                    <p class="text-sm leading-relaxed whitespace-pre-line text-foreground/90">{{ $ownReview['comment'] }}</p>
                    @if ($ownReview['images'])
                        <div class="grid grid-cols-4 gap-2">
                            @foreach ($ownReview['images'] as $image)
                                <span wire:key="own-{{ $image['path'] }}" class="relative aspect-square overflow-hidden rounded-lg border bg-muted">
                                    <x-remote-image :src="$image['url']" alt="" sizes="96px" />
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div x-show="confirming" x-cloak class="space-y-3 rounded-xl border border-destructive/30 bg-destructive/5 p-4">
                    <p class="text-sm text-foreground">Delete your review? Its photos will be removed too. This can't be undone.</p>
                    <div class="flex justify-end gap-2">
                        <x-ui.button variant="outline" size="sm" x-on:click="confirming = false" wire:loading.attr="disabled" wire:target="deleteReview">Keep it</x-ui.button>
                        <x-ui.button variant="destructive" size="sm" wire:click="deleteReview" wire:loading.attr="disabled" wire:target="deleteReview">
                            <x-lucide-loader-2 class="size-4 animate-spin" wire:loading wire:target="deleteReview" />
                            Delete review
                        </x-ui.button>
                    </div>
                </div>
                <div x-show="! confirming" class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <x-ui.button variant="outline" class="text-destructive hover:bg-destructive/10 hover:text-destructive" x-on:click="confirming = true">
                        <x-lucide-trash-2 class="size-4" /> Delete
                    </x-ui.button>
                    <x-ui.button wire:click="startEditing">
                        <x-lucide-pencil class="size-4" /> Edit review
                    </x-ui.button>
                </div>
            </div>
        @else
            <div class="grid gap-4" wire:key="review-form">
                @if (! $ownReview && $buyer['reviewer_name'])
                    <p class="flex items-center gap-2 rounded-lg bg-secondary/60 px-3 py-2 text-xs text-primary">
                        <x-lucide-shield-check class="size-4 shrink-0" />
                        Verified buyer — your review will appear as “{{ $buyer['reviewer_name'] }}”.
                    </p>
                @endif

                <form novalidate class="space-y-5" wire:submit="save">
                    <div class="space-y-1.5">
                        <x-ui.label class="text-sm text-foreground">Your rating<span class="text-destructive">*</span></x-ui.label>
                        <x-product.star-input model="rating" :invalid="$errors->has('rating')" x-on:rated="$refs.ratingError?.classList.add('hidden')" />
                        @error('rating')
                            <p x-ref="ratingError" class="text-xs text-destructive">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-1.5" x-data="{ get length() { return String($wire.comment ?? '').trim().length } }">
                        <div class="flex items-center justify-between gap-2">
                            <x-ui.label for="review-comment" class="text-sm text-foreground">Your review<span class="text-destructive">*</span></x-ui.label>
                            <span class="text-xs text-muted-foreground" x-bind:class="length > 1000 ? 'text-destructive' : 'text-muted-foreground'">
                                <span x-text="length">{{ mb_strlen(trim($comment)) }}</span>/1000
                            </span>
                        </div>
                        <x-ui.textarea id="review-comment" rows="5" maxlength="1050" wire:model="comment"
                            placeholder="How was the quality, size, taste or packaging? Would you recommend it?"
                            :invalid="$errors->has('comment')" :aria-describedby="$errors->has('comment') ? 'review-comment-error' : null"
                            x-on:input="$refs.commentError?.classList.add('hidden')" class="resize-y" />
                        @error('comment')
                            <p id="review-comment-error" x-ref="commentError" class="text-xs text-destructive">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <x-ui.label class="text-sm text-foreground">Photos <span class="font-normal text-muted-foreground">(optional)</span></x-ui.label>
                            <span class="text-xs text-muted-foreground">{{ $total }}/{{ $maxImages }}</span>
                        </div>
                        <div class="grid grid-cols-4 gap-2">
                            @foreach ($keepImages as $index => $path)
                                <div wire:key="kept-{{ $path }}" class="relative aspect-square overflow-hidden rounded-xl border bg-muted">
                                    <x-remote-image :src="App\Services\ReviewImageService::url($path)" alt="" sizes="96px" />
                                    <button type="button" wire:click="removeKeptImage(@js($path))" aria-label="Remove photo {{ $index + 1 }}"
                                        class="absolute top-1 right-1 flex size-6 items-center justify-center rounded-full bg-black/70 text-white transition-colors hover:bg-destructive">
                                        <x-lucide-x class="size-3.5" />
                                    </button>
                                </div>
                            @endforeach
                            @foreach ($photos as $index => $photo)
                                <div wire:key="photo-{{ $photo->getFilename() }}" class="relative aspect-square overflow-hidden rounded-xl border bg-muted">
                                    <img src="{{ $photo->isPreviewable() ? $photo->temporaryUrl() : '' }}" alt="" class="absolute inset-0 size-full object-cover">
                                    <button type="button" wire:click="removePhoto({{ $index }})" aria-label="Remove new photo {{ $index + 1 }}"
                                        class="absolute top-1 right-1 flex size-6 items-center justify-center rounded-full bg-black/70 text-white transition-colors hover:bg-destructive">
                                        <x-lucide-x class="size-3.5" />
                                    </button>
                                </div>
                            @endforeach
                            @if ($total < $maxImages)
                                <button type="button" x-on:click="$refs.photoInput.click()" wire:loading.attr="disabled" wire:target="newPhotos"
                                    class="flex aspect-square flex-col items-center justify-center gap-1 rounded-xl border-2 border-dashed border-input text-xs text-muted-foreground transition-colors hover:border-primary hover:text-primary disabled:opacity-60">
                                    <x-lucide-loader-2 class="size-5 animate-spin" wire:loading wire:target="newPhotos" />
                                    <x-lucide-image-plus class="size-5" wire:loading.remove wire:target="newPhotos" />
                                    Add photo
                                </button>
                            @endif
                        </div>
                        <input type="file" x-ref="photoInput" wire:model="newPhotos" accept="image/jpeg,image/png,image/webp" multiple hidden
                            x-on:livewire-upload-finish="$el.value = ''" x-on:livewire-upload-error="$el.value = ''">
                        @php($imageError = $errors->first('images') ?: $errors->first('newPhotos') ?: $errors->first('newPhotos.*'))
                        <p @class(['text-xs', 'text-destructive' => $imageError, 'text-muted-foreground' => ! $imageError])>
                            {{ $imageError ?: 'JPG, PNG or WebP, up to 5 MB each.' }}
                        </p>
                    </div>

                    @error('form')
                        <x-ui.alert variant="destructive">{{ $message }}</x-ui.alert>
                    @enderror

                    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <x-ui.button variant="outline" wire:click="cancelForm" wire:loading.attr="disabled" wire:target="save">Cancel</x-ui.button>
                        <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="save,newPhotos">
                            <x-lucide-loader-2 class="size-4 animate-spin" wire:loading wire:target="save" />
                            {{ $ownReview ? 'Save changes' : 'Post review' }}
                        </x-ui.button>
                    </div>
                </form>
            </div>
        @endif
    </x-ui.dialog>

    <x-ui.dialog model="viewer" :close-button="false" x-on:keydown.arrow-right="go(1)" x-on:keydown.arrow-left="go(-1)"
        class="max-w-[calc(100%-1rem)] bg-black p-2 sm:max-w-3xl">
        <h2 class="sr-only">Review photo</h2>
        <template x-if="viewer">
            <div class="relative aspect-square w-full overflow-hidden rounded-lg sm:aspect-[4/3]">
                <img x-bind:src="viewer.images[viewer.index]" x-bind:alt="`Review photo ${viewer.index + 1}`" class="absolute inset-0 size-full object-contain">
                <template x-if="viewer.images.length > 1">
                    <div>
                        <button type="button" x-on:click="go(-1)" aria-label="Previous photo" class="{{ $arrow }} left-2">
                            <x-lucide-chevron-left class="size-5" />
                        </button>
                        <button type="button" x-on:click="go(1)" aria-label="Next photo" class="{{ $arrow }} right-2">
                            <x-lucide-chevron-right class="size-5" />
                        </button>
                        <span class="absolute bottom-2 left-1/2 -translate-x-1/2 rounded-full bg-black/60 px-2.5 py-0.5 text-xs text-white"
                            x-text="`${viewer.index + 1} / ${viewer.images.length}`"></span>
                    </div>
                </template>
            </div>
        </template>
        <button type="button" x-on:click="viewer = null" aria-label="Close"
            class="absolute top-2 right-2 z-10 flex size-7 items-center justify-center rounded-[min(var(--radius-md),12px)] bg-white/85 text-foreground hover:bg-white">
            <x-lucide-x class="size-4" />
        </button>
    </x-ui.dialog>
</section>
