<?php

namespace App\Livewire\Pages\Blog;

use App\Http\Resources\BlogCommentResource;
use App\Http\Resources\BlogPostResource;
use App\Models\BlogComment;
use App\Models\User;
use App\Services\BlogService;
use App\Support\Blog;
use App\Support\NamedRateLimit;
use App\Support\Resources;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;

class Show extends Component
{
    private const COMMENTS_PER_PAGE = 10;

    #[Locked]
    public string $slug = '';

    #[Locked]
    public int $postId = 0;

    public string $commentBody = '';

    public int $commentsShown = self::COMMENTS_PER_PAGE;

    public function mount(string $slug, BlogService $blog): void
    {
        $post = $blog->find($slug);
        abort_if($post === null, 404);

        $this->slug = $post->slug;
        $this->postId = $post->id;
    }

    /**
     * Counts the visit once per session. Called from the browser (`wire:init`), so crawlers don't count.
     */
    #[Renderless]
    public function recordView(BlogService $blog): void
    {
        $key = 'blog.viewed.'.$this->postId;

        if (session()->has($key) || ! NamedRateLimit::attempt('tracking')) {
            return;
        }

        session()->put($key, true);
        $blog->recordView($this->postId);
    }

    public function toggleLike(BlogService $blog): void
    {
        if (! ($user = $this->reader())) {
            return;
        }

        if ($blog->engagement($this->postId, $user)['liked']) {
            $blog->unlike($this->postId, $user);
        } else {
            $blog->like($this->postId, $user);
        }
    }

    public function postComment(BlogService $blog): void
    {
        if (! ($user = $this->reader())) {
            return;
        }

        $this->commentBody = (string) $blog->normalizeComment($this->commentBody);

        $this->validate(
            ['commentBody' => $blog->commentRules()['body']],
            ['commentBody.required' => 'Write at least 2 characters.', 'commentBody.min' => 'Write at least 2 characters.'],
            ['commentBody' => 'comment'],
        );

        $blog->addComment($this->postId, $user, $this->commentBody);

        $this->reset('commentBody');
        $this->dispatch('toast', type: 'success', message: 'Thanks! Your comment is posted.');
    }

    public function deleteComment(int $commentId, BlogService $blog): void
    {
        if (! ($user = $this->reader())) {
            return;
        }

        $comment = BlogComment::query()->where('blog_post_id', $this->postId)->find($commentId);

        if ($comment === null || ! $blog->deleteOwnComment($comment, $user)) {
            $this->dispatch('toast', type: 'error', message: 'You are not authorized to perform this action.');

            return;
        }

        $this->dispatch('toast', type: 'success', message: 'Comment deleted.');
    }

    public function loadMoreComments(): void
    {
        $this->commentsShown += self::COMMENTS_PER_PAGE;
    }

    public function render(): View
    {
        $blog = app(BlogService::class);
        $model = $blog->find($this->slug);
        abort_if($model === null, 404);

        $post = Resources::one((new BlogPostResource($model))->full());
        $user = auth()->user();
        $comments = $blog->comments($model->id, $this->commentsShown, 1);
        $commentResources = BlogCommentResource::collection($comments);
        $commentResources->collection->each(fn (BlogCommentResource $resource) => $resource->viewer($user?->id));
        $content = Blog::withHeadingIds((string) ($post['content'] ?? ''));

        return view('livewire.pages.blog.show', [
            'post' => $post,
            'html' => $content['html'],
            'headings' => $content['headings'],
            'related' => Resources::many(BlogPostResource::collection($blog->related($model))),
            'engagement' => $blog->engagement($model->id, $user),
            'comments' => Resources::many($commentResources),
            'hasMoreComments' => $comments->hasMorePages(),
            'signedIn' => $user !== null,
            'loginUrl' => route('login', ['redirect' => route('blog.show', ['slug' => $this->slug], false)]),
            'url' => Blog::postUrl($this->slug),
        ])->layout('layouts::app', ['seo' => $this->seo($post)]);
    }

    /**
     * @param  array<string, mixed>  $post
     */
    private function seo(array $post): Seo
    {
        return Seo::make(($post['meta_title'] ?? null) ?: $post['title'], Blog::description($post))
            ->path(route('blog.show', ['slug' => $post['slug']], false))
            ->image(Blog::cover($post))
            ->keywords($post['tags'])
            ->article([
                'publishedTime' => $post['published_at'],
                'modifiedTime' => $post['updated_at'],
                'authors' => isset($post['author']['name']) ? [$post['author']['name']] : [],
                'section' => $post['category']['name'] ?? null,
                'tags' => $post['tags'],
            ])
            ->jsonLd(Blog::postJsonLd($post));
    }

    /**
     * The signed-in, active reader; guests are sent to sign in and come back here.
     */
    private function reader(): ?User
    {
        $user = auth()->user();

        if (! $user instanceof User || ! $user->is_active) {
            $this->redirect(route('login', ['redirect' => route('blog.show', ['slug' => $this->slug], false)]), navigate: true);

            return null;
        }

        if (! NamedRateLimit::attempt('writes')) {
            $this->dispatch('toast', type: 'error', message: 'Too many requests. Please wait a moment and try again.');

            return null;
        }

        return $user;
    }
}
