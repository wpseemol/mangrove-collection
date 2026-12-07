<?php

namespace App\Livewire;

use App\Http\Requests\ReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Models\Product;
use App\Models\ProductReview;
use App\Rules\SafeText;
use App\Services\ReviewService;
use App\Support\NamedRateLimit;
use App\Support\Resources;
use App\Support\ReviewerIdentity;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * Verified-buyer reviews for one product: rating summary, filtered list and the
 * write / edit / delete dialog. A phone-or-email check issues a short-lived review
 * token that is kept in the visitor's session (never sent to the browser).
 */
class ProductReviews extends Component
{
    use WithFileUploads, WithPagination;

    public const PER_PAGE = 10;

    public const PAGE_NAME = 'reviews';

    private const UNSAFE_TEXT_MESSAGE = 'This field must not contain HTML, PHP, script or SQL code.';

    private const TOO_MANY_MESSAGE = 'Too many attempts. Please wait a minute and try again.';

    #[Locked]
    public int $productId;

    #[Locked]
    public bool $autoOpen = false;

    public ?int $filterRating = null;

    public bool $withPhotos = false;

    public string $sort = 'newest';

    public bool $showDialog = false;

    public bool $editing = false;

    public string $contact = '';

    /** @var array{status: string, message: string}|null */
    public ?array $checkResult = null;

    public int $rating = 0;

    public string $comment = '';

    /** @var list<string> stored photo paths the buyer keeps while editing */
    public array $keepImages = [];

    /** @var list<TemporaryUploadedFile> accepted new photos */
    public array $photos = [];

    /** @var list<TemporaryUploadedFile> upload buffer of the file input */
    public array $newPhotos = [];

    public function mount(int $productId, bool $autoOpen = false): void
    {
        $this->productId = $productId;
        $this->autoOpen = $autoOpen;

        if ($autoOpen) {
            $this->openDialog();
        }
    }

    #[Computed]
    public function product(): Product
    {
        return Product::query()->published()->findOrFail($this->productId);
    }

    /**
     * The verified buyer for this product, while their review token is valid.
     *
     * @return array{status: string, reviewer_name: ?string, review: ?array<string, mixed>}|null
     */
    #[Computed]
    public function buyer(): ?array
    {
        $identity = $this->identity();

        if (! $identity) {
            return null;
        }

        $check = app(ReviewService::class)->check($this->product, $identity);

        if (! in_array($check['status'], ['can_review', 'already_reviewed'], true)) {
            return null;
        }

        return [
            'status' => $check['status'],
            'reviewer_name' => $check['order'] ? (new ProductReview(['reviewer_name' => $check['order']->customer_name]))->displayName() : null,
            'review' => $check['review'] ? Resources::one(new ReviewResource($check['review'])) : null,
        ];
    }

    public function openDialog(bool $editing = false): void
    {
        $this->resetErrorBag();
        $this->contact = '';
        $this->checkResult = null;
        $this->editing = $editing;
        $this->fillForm();
        $this->showDialog = true;
    }

    public function closeDialog(): void
    {
        $this->showDialog = false;
        $this->editing = false;
    }

    public function startEditing(): void
    {
        $this->resetErrorBag();
        $this->fillForm();
        $this->editing = true;
    }

    public function cancelForm(): void
    {
        if ($this->buyer['review'] ?? null) {
            $this->editing = false;

            return;
        }

        $this->closeDialog();
    }

    /** Buyer check with the typed phone/email, or the signed-in account when `$asUser`. */
    public function verify(ReviewService $reviews, bool $asUser = false): void
    {
        $this->resetErrorBag('contact');
        $this->checkResult = null;
        $contact = $asUser ? null : trim($this->contact);

        if ($contact !== null) {
            $problem = match (true) {
                $contact === '' => 'Enter the phone number or email you used when ordering.',
                SafeText::isUnsafe($contact) => self::UNSAFE_TEXT_MESSAGE,
                mb_strlen($contact) > 255 || ReviewerIdentity::fromContact($contact) === null => 'Enter a valid mobile number (e.g. 01712345678) or email address.',
                default => null,
            };

            if ($problem) {
                $this->addError('contact', $problem);

                return;
            }
        }

        if (! NamedRateLimit::attempt('review-verify', ['contact' => $contact ?? ''])) {
            $this->addError('contact', self::TOO_MANY_MESSAGE);

            return;
        }

        $result = $reviews->verification($this->product, $reviews->identityFor($contact, auth()->user()));

        if (! $result['eligible']) {
            $this->checkResult = Arr::only($result, ['status', 'message']);

            return;
        }

        session()->put($this->tokenKey(), $result['token']);
        unset($this->buyer);
        $this->editing = false;
        $this->fillForm();
    }

    /** New photos picked in the file input: checked one by one like the old client-side checks. */
    public function updatedNewPhotos(): void
    {
        $files = array_values(array_filter(Arr::wrap($this->newPhotos), fn ($file) => $file instanceof TemporaryUploadedFile));
        $this->newPhotos = [];
        $this->resetErrorBag(['images', 'newPhotos', 'newPhotos.*']);

        $room = ReviewService::MAX_IMAGES - count($this->keepImages) - count($this->photos);
        $problems = count($files) > $room ? ['You can add up to '.ReviewService::MAX_IMAGES.' photos.'] : [];

        foreach (array_slice($files, 0, max(0, $room)) as $file) {
            $problem = $this->photoProblem($file);

            if ($problem) {
                $problems[] = $problem;
                $file->delete();
            } else {
                $this->photos[] = $file;
            }
        }

        if ($problems) {
            $this->addError('images', $problems[0]);
        }
    }

    public function removePhoto(int $index): void
    {
        $photo = $this->photos[$index] ?? null;

        if ($photo instanceof TemporaryUploadedFile) {
            $photo->delete();
        }

        unset($this->photos[$index]);
        $this->photos = array_values($this->photos);
    }

    public function removeKeptImage(string $path): void
    {
        $this->keepImages = array_values(array_diff($this->keepImages, [$path]));
    }

    public function save(ReviewService $reviews): void
    {
        $identity = $this->identity();

        if (! $identity) {
            $this->expire();

            return;
        }

        $this->comment = ReviewRequest::cleanComment($this->comment);
        $this->resetErrorBag();

        if (! $this->passesFormChecks()) {
            return;
        }

        if (! NamedRateLimit::attempt('uploads')) {
            $this->addError('form', self::TOO_MANY_MESSAGE);

            return;
        }

        $data = $this->validatedReview();

        if ($data === null) {
            return;
        }

        $own = $this->ownReview($identity);

        try {
            $own
                ? $reviews->update($own, $data, $this->keepImages, $this->photos)
                : $reviews->create($this->product, $identity, $data, $this->photos);
        } catch (ValidationException $e) {
            $this->showServiceErrors($e);

            return;
        }

        $this->photos = [];
        $this->editing = false;
        $this->showDialog = false;
        unset($this->buyer);
        $this->dispatch('review-saved');
        $this->dispatch('toast', type: 'success', message: $own ? 'Your review has been updated.' : 'Thanks! Your review is now live.');
    }

    public function deleteReview(ReviewService $reviews): void
    {
        $identity = $this->identity();

        if (! $identity) {
            $this->expire();

            return;
        }

        if (! NamedRateLimit::attempt('writes')) {
            $this->dispatch('toast', type: 'error', message: self::TOO_MANY_MESSAGE);

            return;
        }

        $review = $this->ownReview($identity);
        unset($this->buyer);

        if (! $review) {
            $this->dispatch('review-saved');
            $this->dispatch('toast', type: 'error', message: 'This review no longer exists.');

            return;
        }

        $reviews->delete($review);

        $this->closeDialog();
        $this->dispatch('review-saved');
        $this->dispatch('toast', type: 'success', message: 'Your review has been deleted.');
    }

    public function setRatingFilter(?int $rating): void
    {
        $this->filterRating = $rating !== null && $rating === $this->filterRating ? null : $rating;
        $this->resetPage(self::PAGE_NAME);
    }

    public function togglePhotos(): void
    {
        $this->withPhotos = ! $this->withPhotos;
        $this->resetPage(self::PAGE_NAME);
    }

    public function clearFilters(): void
    {
        $this->filterRating = null;
        $this->withPhotos = false;
        $this->resetPage(self::PAGE_NAME);
    }

    public function updatedSort(): void
    {
        $this->resetPage(self::PAGE_NAME);
    }

    public function render(ReviewService $reviews): View
    {
        $product = $this->product;
        $rating = in_array($this->filterRating, [1, 2, 3, 4, 5], true) ? $this->filterRating : null;
        $sort = in_array($this->sort, ReviewService::SORTS, true) ? $this->sort : 'newest';
        $summary = $reviews->summary($product);

        $page = $summary['count'] > 0
            ? $reviews->publishedReviews($product, ['rating' => $rating, 'with_photos' => $this->withPhotos, 'sort' => $sort], self::PER_PAGE, self::PAGE_NAME)
            : null;

        return view('livewire.product-reviews', [
            'product' => $product,
            'summary' => $summary,
            'reviews' => $page ? Resources::paginated(ReviewResource::collection($page), $page) : null,
            'buyer' => $this->buyer,
            'filtered' => $rating !== null || $this->withPhotos,
            'activeRating' => $rating,
            'sorts' => ['newest' => 'Newest', 'highest' => 'Highest rated', 'lowest' => 'Lowest rated'],
        ]);
    }

    private function tokenKey(): string
    {
        return 'review-token.'.$this->productId;
    }

    private function identity(): ?ReviewerIdentity
    {
        $token = session()->get($this->tokenKey());
        $identity = ReviewerIdentity::fromToken(is_string($token) ? $token : null, $this->productId);

        if (! $identity && $token !== null) {
            session()->forget($this->tokenKey());
        }

        return $identity;
    }

    private function ownReview(ReviewerIdentity $identity): ?ProductReview
    {
        return app(ReviewService::class)->existingReview($this->product, $identity);
    }

    private function expire(): void
    {
        session()->forget($this->tokenKey());
        unset($this->buyer);
        $this->editing = false;
        $this->dispatch('toast', type: 'error', message: ReviewService::EXPIRED_MESSAGE);
    }

    /** Starts the form from the buyer's own review (when editing) or blank. */
    private function fillForm(): void
    {
        foreach ($this->photos as $photo) {
            $photo->delete();
        }

        $review = $this->buyer['review'] ?? null;
        $this->rating = (int) ($review['rating'] ?? 0);
        $this->comment = (string) ($review['comment'] ?? '');
        $this->keepImages = array_column($review['images'] ?? [], 'path');
        $this->photos = [];
        $this->newPhotos = [];
    }

    private function photoProblem(TemporaryUploadedFile $file): ?string
    {
        $name = $file->getClientOriginalName();
        $validator = Validator::make(['photo' => $file], ['photo' => ReviewRequest::imageRules()]);

        if ($validator->passes()) {
            return null;
        }

        $failed = array_change_key_case($validator->failed()['photo'] ?? [], CASE_LOWER);

        return match (true) {
            isset($failed['image']) || isset($failed['mimes']) || isset($failed['file']) => "\"{$name}\" is not a JPG, PNG or WebP photo.",
            isset($failed['max']) => "\"{$name}\" is larger than 5 MB.",
            default => "\"{$name}\" must be between 200 and 4096 pixels wide and tall.",
        };
    }

    /** The checks the old review form ran before sending, with the same messages. */
    private function passesFormChecks(): bool
    {
        $length = mb_strlen($this->comment);

        if ($this->rating < 1 || $this->rating > 5) {
            $this->addError('rating', 'Please choose a star rating.');
        }

        if ($length < 10) {
            $this->addError('comment', 'Please write at least 10 characters.');
        } elseif ($length > 1000) {
            $this->addError('comment', 'Please keep your review under 1000 characters.');
        } elseif (SafeText::isUnsafe($this->comment)) {
            $this->addError('comment', self::UNSAFE_TEXT_MESSAGE);
        }

        if (count($this->keepImages) + count($this->photos) > ReviewService::MAX_IMAGES) {
            $this->addError('images', 'You can add up to '.ReviewService::MAX_IMAGES.' photos.');
        }

        return $this->getErrorBag()->isEmpty();
    }

    /**
     * Server-side validation with the API's ReviewRequest rules.
     *
     * @return array{rating: int, comment: string}|null
     */
    private function validatedReview(): ?array
    {
        $validator = Validator::make(
            ['rating' => $this->rating, 'comment' => $this->comment, 'images' => $this->photos, 'keep_images' => $this->keepImages],
            ReviewRequest::fieldRules(),
            ReviewRequest::fieldMessages(),
            ReviewRequest::fieldAttributes(),
        );

        if ($validator->fails()) {
            $this->showServiceErrors(new ValidationException($validator));

            return null;
        }

        return ['rating' => $this->rating, 'comment' => $this->comment];
    }

    private function showServiceErrors(ValidationException $e): void
    {
        foreach ($e->errors() as $key => $messages) {
            $field = match (true) {
                $key === 'rating', $key === 'comment' => $key,
                str_starts_with($key, 'images'), str_starts_with($key, 'keep_images') => 'images',
                default => 'form',
            };

            if (! $this->getErrorBag()->has($field)) {
                $this->addError($field, $messages[0]);
            }
        }
    }
}
