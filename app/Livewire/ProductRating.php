<?php

namespace App\Livewire;

use App\Models\Product;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/** Rating link under the product title; refreshes when the visitor writes, edits or deletes a review. */
class ProductRating extends Component
{
    #[Locked]
    public int $productId;

    public float $average = 0;

    public int $count = 0;

    /**
     * @param  array{average: float|int, count: int}  $rating
     */
    public function mount(int $productId, array $rating): void
    {
        $this->productId = $productId;
        $this->average = (float) $rating['average'];
        $this->count = (int) $rating['count'];
    }

    #[On('review-saved')]
    public function refreshRating(): void
    {
        $product = Product::query()->find($this->productId, ['id', 'rating_avg', 'rating_count']);

        $this->average = (float) $product?->rating_avg;
        $this->count = (int) $product?->rating_count;
    }

    public function render(): View
    {
        return view('livewire.product-rating');
    }
}
