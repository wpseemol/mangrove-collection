<?php

namespace App\Http\Requests;

use App\Rules\SafeText;
use App\Services\ReviewImageService;
use App\Services\ReviewService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/** Writing or editing a review (multipart: photos are optional). The storefront review form reuses the static rules. */
class ReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return self::fieldRules();
    }

    public function attributes(): array
    {
        return self::fieldAttributes();
    }

    public function messages(): array
    {
        return self::fieldMessages();
    }

    /**
     * @return array<string, list<mixed>>
     */
    public static function fieldRules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'min:10', 'max:1000', new SafeText],
            'images' => ['nullable', 'array', 'max:'.ReviewService::MAX_IMAGES],
            'images.*' => self::imageRules(),
            'keep_images' => ['nullable', 'array', 'max:'.ReviewService::MAX_IMAGES],
            'keep_images.*' => ['string', 'max:255', function (string $attribute, mixed $value, \Closure $fail) {
                if (! ReviewImageService::isOwnPath($value)) {
                    $fail('One of the kept photos is invalid.');
                }
            }],
        ];
    }

    /**
     * @return list<string>
     */
    public static function imageRules(): array
    {
        return ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=200,min_height=200,max_width=4096,max_height=4096'];
    }

    /**
     * @return array<string, string>
     */
    public static function fieldAttributes(): array
    {
        return [
            'images.*' => 'photo',
            'comment' => 'review',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function fieldMessages(): array
    {
        return [
            'images.*.dimensions' => 'Each photo must be between 200 and 4096 pixels wide and tall.',
            'images.*.max' => 'Each photo must be 5 MB or smaller.',
            'images.max' => 'You can add up to '.ReviewService::MAX_IMAGES.' photos.',
        ];
    }

    /** Normalises line endings and collapses runs of blank lines. */
    public static function cleanComment(string $comment): string
    {
        return trim(preg_replace("/\n{3,}/", "\n\n", str_replace("\r\n", "\n", $comment)));
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('comment'))) {
            $this->merge(['comment' => self::cleanComment($this->input('comment'))]);
        }
    }

    /**
     * @return array{rating: int, comment: string}
     */
    public function reviewData(): array
    {
        return ['rating' => $this->integer('rating'), 'comment' => $this->string('comment')->toString()];
    }

    /**
     * @return list<UploadedFile>
     */
    public function newImages(): array
    {
        return array_values($this->file('images', []));
    }

    /**
     * @return list<string>
     */
    public function keptImages(): array
    {
        return array_values(array_filter((array) $this->input('keep_images', []), 'is_string'));
    }
}
