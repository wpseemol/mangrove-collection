<?php

namespace App\Http\Controllers\Api\V1\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\BlogCategoryResource;
use App\Http\Resources\BlogCommentResource;
use App\Http\Resources\BlogPostResource;
use App\Models\BlogComment;
use App\Rules\SafeText;
use App\Services\BlogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * Public blog: published posts whose date has come, outside hidden categories.
 * Anyone can read; only signed-in users can like and comment.
 */
class BlogController extends Controller
{
    public function __construct(private BlogService $blog) {}

    public function categories(): AnonymousResourceCollection
    {
        return BlogCategoryResource::collection($this->blog->categories());
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100', new SafeText],
            'category' => ['nullable', 'string', 'max:255', 'regex:'.BlogService::SLUG],
            'tag' => ['nullable', 'string', 'max:50', new SafeText],
            'featured' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(BlogService::SORTS)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:48'],
        ]);

        $posts = $this->blog->posts([
            'q' => $request->query('q'),
            'category' => $request->query('category'),
            'tag' => $request->query('tag'),
            'featured' => $request->boolean('featured'),
            'sort' => $request->query('sort'),
        ], (int) $request->query('per_page', 12))->withQueryString();

        return BlogPostResource::collection($posts);
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $post = $this->blog->find($slug);
        abort_if($post === null, 404, 'Resource not found.');

        // Server-rendered pages are cached and pass `track=0`; the visitor's browser records the view instead.
        if ($request->query('track') !== '0') {
            $this->blog->recordView($post->id);
        }

        return response()->json([
            'data' => (new BlogPostResource($post))->full()->resolve($request),
            'related' => BlogPostResource::collection($this->blog->related($post))->resolve($request),
        ]);
    }

    public function view(string $slug): JsonResponse
    {
        $this->blog->recordView($this->blog->findPublished($slug)->id);

        return response()->json(null, 204);
    }

    public function engagement(Request $request, string $slug): JsonResponse
    {
        $post = $this->blog->findPublished($slug);

        return response()->json(['data' => $this->blog->engagement($post->id, $request->user('sanctum'))]);
    }

    public function like(Request $request, string $slug): JsonResponse
    {
        $post = $this->blog->findPublished($slug);

        return response()->json(['data' => [
            'liked' => true,
            'likes_count' => $this->blog->like($post->id, $request->user()),
        ]]);
    }

    public function unlike(Request $request, string $slug): JsonResponse
    {
        $post = $this->blog->findPublished($slug);

        return response()->json(['data' => [
            'liked' => false,
            'likes_count' => $this->blog->unlike($post->id, $request->user()),
        ]]);
    }

    public function comments(Request $request, string $slug): AnonymousResourceCollection
    {
        $post = $this->blog->findPublished($slug);
        $request->validate(['per_page' => ['nullable', 'integer', 'min:1', 'max:50']]);
        $viewerId = $request->user('sanctum')?->id;

        $comments = $this->blog->comments($post->id, (int) $request->query('per_page', 20))->withQueryString();

        return tap(
            BlogCommentResource::collection($comments),
            fn (AnonymousResourceCollection $collection) => $collection->collection->each(
                fn (BlogCommentResource $resource) => $resource->viewer($viewerId),
            ),
        );
    }

    public function comment(Request $request, string $slug): JsonResponse
    {
        $post = $this->blog->findPublished($slug);

        if ($request->has('body')) {
            $request->merge(['body' => $this->blog->normalizeComment($request->input('body'))]);
        }

        $data = $request->validate($this->blog->commentRules(), [], ['body' => 'comment']);

        $comment = $this->blog->addComment($post->id, $request->user(), $data['body']);

        return (new BlogCommentResource($comment))->viewer($request->user()->id)->response()->setStatusCode(201);
    }

    /**
     * Authors can remove their own comments; staff moderate from the dashboard.
     */
    public function destroyComment(Request $request, BlogComment $comment): JsonResponse
    {
        abort_unless($this->blog->deleteOwnComment($comment, $request->user()), 403, 'You are not authorized to perform this action.');

        return response()->json(null, 204);
    }
}
