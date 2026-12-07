{{-- Comments of the blog post page; actions (`postComment`, `deleteComment`, `loadMoreComments`) live on the page component. --}}
@use('App\Support\Blog')
@props(['comments', 'count' => 0, 'hasMore' => false, 'signedIn' => false, 'loginUrl'])

<section id="comments" aria-labelledby="comments-title" {{ $attributes->twMerge('scroll-mt-24') }}>
    <h2 id="comments-title" class="font-heading mb-5 flex items-center gap-2 text-2xl font-semibold text-foreground">
        <x-lucide-message-circle class="size-6 text-primary" /> Comments
        @if ($count > 0)
            <span class="text-base font-normal text-muted-foreground">({{ $count }})</span>
        @endif
    </h2>

    @if ($signedIn)
        <form wire:submit="postComment" class="rounded-2xl border bg-card p-4" x-data>
            <label for="comment-body" class="sr-only">Your comment</label>
            <x-ui.textarea
                id="comment-body"
                wire:model="commentBody"
                maxlength="2000"
                rows="3"
                placeholder="Share a tip, a question or how your recipe turned out…"
                :invalid="$errors->has('commentBody')"
                class="resize-y border-0 bg-transparent p-0 shadow-none focus-visible:ring-0"
            />
            <div class="mt-3 flex items-center justify-between gap-3 border-t pt-3">
                @error('commentBody')
                    <p class="text-xs text-destructive">{{ $message }}</p>
                @else
                    <p class="text-xs text-muted-foreground"><span x-text="($wire.commentBody ?? '').length">0</span>/2000 · Be kind; links and HTML are not allowed.</p>
                @enderror
                <x-ui.button type="submit" size="sm" class="rounded-full" wire:loading.attr="disabled" wire:target="postComment">
                    <x-lucide-loader-circle class="animate-spin" wire:loading wire:target="postComment" />
                    <x-lucide-send wire:loading.remove wire:target="postComment" /> Post
                </x-ui.button>
            </div>
        </form>
    @else
        <div class="flex flex-col items-start gap-3 rounded-2xl border border-dashed bg-surface p-5 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm text-muted-foreground">Sign in to like, comment on and share this article.</p>
            <x-ui.button :href="$loginUrl" wire:navigate class="rounded-full">
                <x-lucide-log-in /> Sign in
            </x-ui.button>
        </div>
    @endif

    <ul class="mt-6 space-y-5">
        @foreach ($comments as $comment)
            <li wire:key="comment-{{ $comment['id'] }}" class="flex gap-3">
                <x-blog.avatar :src="$comment['author']['avatar'] ?? null" :name="$comment['author']['name'] ?? null" class="size-10" fallback-class="bg-secondary text-sm text-primary" />
                <div class="min-w-0 flex-1">
                    <div class="rounded-2xl rounded-tl-sm bg-muted/60 px-4 py-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-sm font-semibold text-foreground">{{ $comment['author']['name'] ?? 'Customer' }}</span>
                            <time datetime="{{ $comment['created_at'] }}" class="text-xs text-muted-foreground">{{ Blog::timeAgo($comment['created_at']) }}</time>
                        </div>
                        <p class="mt-1 text-[15px] break-words whitespace-pre-line text-foreground/90">{{ $comment['body'] }}</p>
                    </div>
                    @if ($comment['is_mine'])
                        <button
                            type="button"
                            wire:click="deleteComment({{ $comment['id'] }})"
                            wire:loading.attr="disabled"
                            wire:target="deleteComment"
                            class="mt-1 ml-2 inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-destructive"
                        >
                            <x-lucide-trash-2 class="size-3" /> Delete
                        </button>
                    @endif
                </div>
            </li>
        @endforeach
    </ul>

    @if (count($comments) === 0)
        <p class="mt-2 text-sm text-muted-foreground">No comments yet. Be the first to share your thoughts.</p>
    @endif

    @if ($hasMore)
        <x-ui.button variant="outline" class="mt-6 rounded-full" wire:click="loadMoreComments" wire:loading.attr="disabled" wire:target="loadMoreComments">
            <x-lucide-loader-circle class="animate-spin" wire:loading wire:target="loadMoreComments" /> Show more comments
        </x-ui.button>
    @endif
</section>
