<?php

namespace App\Http\Controllers\Api\V1\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Models\Product;
use App\Models\ProductReview;
use App\Rules\SafeText;
use App\Services\ReviewService;
use App\Support\ReviewerIdentity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ReviewController extends Controller
{
    /** Published reviews with a rating summary. Query: rating (1-5), with_photos, sort (newest|highest|lowest), page. */
    public function index(Request $request, string $slug, ReviewService $reviews): AnonymousResourceCollection
    {
        $request->validate([
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'with_photos' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:'.implode(',', ReviewService::SORTS)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:30'],
        ]);

        $product = Product::query()->published()->where('slug', $slug)->firstOrFail();

        $page = $reviews->publishedReviews($product, [
            'rating' => $request->query('rating'),
            'with_photos' => $request->boolean('with_photos'),
            'sort' => $request->query('sort'),
        ], (int) $request->query('per_page', 10))->withQueryString();

        return ReviewResource::collection($page)->additional([
            'summary' => $reviews->summary($product),
        ]);
    }

    /**
     * Quick buyer check with one input — the phone number or email used on the
     * order (signed-in customers can skip it). Returns a short-lived token that
     * authorises writing, editing or deleting this customer's review.
     */
    public function verify(Request $request, string $slug, ReviewService $reviews): JsonResponse
    {
        $request->validate([
            'contact' => ['nullable', 'string', 'max:255', new SafeText],
        ]);

        $product = Product::query()->published()->where('slug', $slug)->firstOrFail();
        $identity = $reviews->identityFor($request->string('contact')->toString(), $request->user('sanctum'));
        $result = $reviews->verification($product, $identity);

        return response()->json([
            'data' => [
                ...$result,
                'review' => $result['review'] ? new ReviewResource($result['review']) : null,
            ],
        ]);
    }

    public function store(ReviewRequest $request, string $slug, ReviewService $reviews): JsonResponse
    {
        $product = Product::query()->published()->where('slug', $slug)->firstOrFail();
        $identity = $this->identity($request, $product->id);

        $review = $reviews->create($product, $identity, $request->reviewData(), $request->newImages());

        return (new ReviewResource($review))->response()->setStatusCode(201);
    }

    public function update(ReviewRequest $request, ProductReview $review, ReviewService $reviews): ReviewResource
    {
        $this->authorizeOwner($request, $review);

        return new ReviewResource($reviews->update($review, $request->reviewData(), $request->keptImages(), $request->newImages()));
    }

    public function destroy(Request $request, ProductReview $review, ReviewService $reviews): JsonResponse
    {
        $this->authorizeOwner($request, $review);

        $reviews->delete($review);

        return response()->json(null, 204);
    }

    private function identity(Request $request, int $productId): ReviewerIdentity
    {
        $identity = ReviewerIdentity::fromToken($request->header('X-Review-Token'), $productId);

        abort_unless($identity !== null, 403, ReviewService::EXPIRED_MESSAGE);

        return $identity;
    }

    /** Someone else's review is reported as missing rather than forbidden. */
    private function authorizeOwner(Request $request, ProductReview $review): void
    {
        abort_unless($this->identity($request, $review->product_id)->owns($review), 404);
    }
}
