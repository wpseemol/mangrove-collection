<?php

namespace App\Services;

use App\Models\BlogCategory;
use App\Models\BlogComment;
use App\Models\BlogPost;
use App\Models\BlogPostLike;
use App\Models\User;
use App\Rules\SafeText;
use App\Support\Search;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Public blog reads and reader engagement, shared by the JSON API and the Livewire blog pages.
 * Only published posts whose date has come, outside hidden categories, are ever returned.
 */
class BlogService
{
    public const SLUG = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    public const SORTS = ['latest', 'popular'];

    /**
     * Active categories with their published post counts.
     *
     * @return Collection<int, BlogCategory>
     */
    public function categories(): Collection
    {
        return BlogCategory::query()
            ->where('is_active', true)
            ->withCount(['posts' => fn (Builder $q) => $q->where('status', 'published')->where('published_at', '<=', now())])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * Post cards matching storefront filters. Filters must already be validated.
     *
     * @param  array{q?: ?string, category?: ?string, tag?: ?string, featured?: bool, sort?: ?string}  $filters
     * @return LengthAwarePaginator<int, BlogPost>
     */
    public function posts(array $filters, int $perPage = 12, ?int $page = null): LengthAwarePaginator
    {
        return $this->listQuery()
            ->when($filters['q'] ?? null, fn (Builder $q, $term) => $q->where(fn (Builder $q) => $q
                ->where('title', 'like', Search::like($term))
                ->orWhere('excerpt', 'like', Search::like($term))))
            ->when($filters['category'] ?? null, fn (Builder $q, $slug) => $q->whereHas('category', fn (Builder $q) => $q->where('slug', $slug)->where('is_active', true)))
            ->when($filters['tag'] ?? null, fn (Builder $q, $tag) => $q->whereJsonContains('tags', $tag))
            ->when($filters['featured'] ?? false, fn (Builder $q) => $q->where('is_featured', true))
            ->when(
                ($filters['sort'] ?? null) === 'popular',
                fn (Builder $q) => $q->orderByDesc('views')->orderByDesc('published_at'),
                fn (Builder $q) => $q->orderByDesc('published_at')->orderByDesc('id'),
            )
            ->paginate($perPage, page: $page);
    }

    /**
     * A published post with its body and gallery, or null.
     */
    public function find(string $slug): ?BlogPost
    {
        if (! $this->validSlug($slug)) {
            return null;
        }

        return $this->listQuery()->with(['media'])->where('slug', $slug)->first();
    }

    /**
     * The three latest posts from the same category (any category when the post has none).
     *
     * @return Collection<int, BlogPost>
     */
    public function related(BlogPost $post): Collection
    {
        return $this->listQuery()
            ->whereKeyNot($post->id)
            ->when($post->blog_category_id, fn (Builder $q, $categoryId) => $q->where('blog_category_id', $categoryId))
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();
    }

    /**
     * Id-only lookup for engagement endpoints; 404 when the post is missing or not public.
     */
    public function findPublished(string $slug): BlogPost
    {
        abort_unless($this->validSlug($slug), 404, 'Resource not found.');

        return BlogPost::query()->published()->where('slug', $slug)->select('id')->firstOrFail();
    }

    public function validSlug(string $slug): bool
    {
        return strlen($slug) <= 255 && preg_match(self::SLUG, $slug) === 1;
    }

    public function recordView(int $postId): void
    {
        BlogPost::query()->whereKey($postId)->increment('views');
    }

    /**
     * @return array{likes_count: int, comments_count: int, liked: bool}
     */
    public function engagement(int $postId, ?User $viewer): array
    {
        return [
            'likes_count' => $this->likesCount($postId),
            'comments_count' => BlogComment::query()->where('blog_post_id', $postId)->where('is_hidden', false)->count(),
            'liked' => $viewer ? BlogPostLike::query()->where('blog_post_id', $postId)->where('user_id', $viewer->id)->exists() : false,
        ];
    }

    public function likesCount(int $postId): int
    {
        return BlogPostLike::query()->where('blog_post_id', $postId)->count();
    }

    /**
     * Likes the post (idempotent) and returns the new like count.
     */
    public function like(int $postId, User $user): int
    {
        // firstOrCreate (not raw insertOrIgnore) so created_at is set the Eloquent way on PHP 8.2 / MySQL.
        BlogPostLike::query()->firstOrCreate([
            'blog_post_id' => $postId,
            'user_id' => $user->id,
        ]);

        return $this->likesCount($postId);
    }

    /**
     * Removes the user's like and returns the new like count.
     */
    public function unlike(int $postId, User $user): int
    {
        BlogPostLike::query()->where('blog_post_id', $postId)->where('user_id', $user->id)->delete();

        return $this->likesCount($postId);
    }

    /**
     * Visible comments, newest first.
     *
     * @return LengthAwarePaginator<int, BlogComment>
     */
    public function comments(int $postId, int $perPage = 20, ?int $page = null): LengthAwarePaginator
    {
        return BlogComment::query()
            ->with('user:id,name,avatar')
            ->where('blog_post_id', $postId)
            ->where('is_hidden', false)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage, page: $page);
    }

    /**
     * Normalises line endings and collapses long runs of blank lines before validation.
     */
    public function normalizeComment(mixed $body): mixed
    {
        return is_string($body)
            ? trim(preg_replace("/\n{3,}/", "\n\n", str_replace("\r\n", "\n", $body)) ?? '')
            : $body;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function commentRules(): array
    {
        return ['body' => ['required', 'string', 'max:2000', new SafeText, 'min:2']];
    }

    public function addComment(int $postId, User $user, string $body): BlogComment
    {
        return BlogComment::query()->create([
            'blog_post_id' => $postId,
            'user_id' => $user->id,
            'body' => $body,
        ])->load('user:id,name,avatar');
    }

    /**
     * Authors can remove their own comments; staff moderate from the dashboard.
     */
    public function deleteOwnComment(BlogComment $comment, User $user): bool
    {
        if ((int) $comment->user_id !== (int) $user->id) {
            return false;
        }

        $comment->delete();

        return true;
    }

    /** @return Builder<BlogPost> */
    private function listQuery(): Builder
    {
        return BlogPost::query()
            ->published()
            ->with(['category', 'author:id,name,avatar', 'media:id,blog_post_id,type'])
            ->withCount(['likes', 'comments' => fn (Builder $q) => $q->where('is_hidden', false)]);
    }
}
