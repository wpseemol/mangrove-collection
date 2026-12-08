<?php

namespace Tests\Feature\Storefront;

use App\Enums\OrderStatus;
use App\Livewire\CartManager;
use App\Livewire\Pages\ProductShow;
use App\Livewire\ProductRating;
use App\Livewire\ProductReviews;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\CartService;
use App\Services\ReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ProductPageTest extends TestCase
{
    use RefreshDatabase;

    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->product = Product::factory()->withVariant(500, 20)->create([
            'name' => 'Sundarban Mud Crab',
            'unit' => 'kg',
            'tags' => ['crab'],
            'description' => '<p>Caught by local collectors.</p>',
        ]);
    }

    public function test_product_page_renders_details_seo_and_json_ld(): void
    {
        ProductVariant::factory()->for($this->product)->create(['title' => 'Jumbo', 'price' => 900, 'compare_price' => 1000, 'stock' => 0]);
        $related = Product::factory()->withVariant(300)->create(['category_id' => $this->product->category_id, 'name' => 'Golda Prawn']);

        $this->get(route('product.show', $this->product->slug))
            ->assertOk()
            ->assertSeeLivewire(ProductShow::class)
            ->assertSeeLivewire(ProductReviews::class)
            ->assertSeeLivewire(ProductRating::class)
            ->assertSee('<title>Sundarban Mud Crab | Mangrove Collection</title>', false)
            ->assertSee('<link rel="canonical" href="'.url('/product/'.$this->product->slug).'">', false)
            ->assertSee('"@type":"Product"', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('"availability":"https://schema.org/InStock"', false)
            ->assertSee('Sundarban Mud Crab')
            ->assertSee('500.00 ৳')
            ->assertSee('/ kg')
            ->assertSee('● In stock')
            ->assertSee('Jumbo')
            ->assertSee('#crab')
            ->assertSee('Caught by local collectors.')
            ->assertSee('Product details')
            ->assertSee('Customer reviews')
            ->assertSee('No reviews yet — be the first')
            ->assertSee('Related products')
            ->assertSee($related->name)
            ->assertSee('productDetail(', false)
            ->assertSee('Directly from the Sundarbans');
    }

    public function test_missing_or_unpublished_products_are_not_found(): void
    {
        $draft = Product::factory()->draft()->withVariant()->create();

        $this->get('/product/no-such-product')->assertNotFound();
        $this->get(route('product.show', $draft->slug))->assertNotFound();
    }

    public function test_review_query_flag_opens_the_review_dialog(): void
    {
        Livewire::withQueryParams(['review' => '1'])
            ->test(ProductShow::class, ['slug' => $this->product->slug])
            ->assertSet('reviewRequested', true);

        Livewire::test(ProductReviews::class, ['productId' => $this->product->id, 'autoOpen' => true])
            ->assertSet('showDialog', true)
            ->assertSee('Phone number or email');

        Livewire::test(ProductReviews::class, ['productId' => $this->product->id])->assertSet('showDialog', false);
    }

    public function test_cart_add_adds_the_selected_variant_or_goes_to_checkout(): void
    {
        $variant = ProductVariant::factory()->for($this->product)->create(['title' => 'Large', 'price' => 800, 'stock' => 5]);

        $this->get(route('product.show', $this->product->slug))
            ->assertSee('select('.$variant->id.')', false)
            ->assertSee('addToCart(true)', false);

        Livewire::test(CartManager::class)
            ->dispatch('cart-add', variantId: $variant->id, quantity: 2, slug: $this->product->slug)
            ->assertSet('open', true)
            ->assertSee('Your cart')
            ->assertSee('Large')
            ->assertDispatched('cart-updated', count: 2)
            ->assertDispatched('toast');

        $this->assertSame(2, app(CartService::class)->count());

        Livewire::test(CartManager::class)
            ->dispatch('cart-add', variantId: $variant->id, quantity: 1, buyNow: true, slug: $this->product->slug)
            ->assertSet('open', false)
            ->assertRedirect(route('checkout'));
    }

    public function test_buyer_check_validates_contact_and_reports_ineligible_customers(): void
    {
        $reviews = Livewire::test(ProductReviews::class, ['productId' => $this->product->id])->call('openDialog');

        $reviews->set('contact', '')->call('verify')->assertHasErrors('contact');
        $reviews->set('contact', '12345')->call('verify')->assertHasErrors('contact');
        $reviews->set('contact', '<script>alert(1)</script>')->call('verify')->assertHasErrors('contact');

        $reviews->set('contact', '01712345678')->call('verify')
            ->assertHasNoErrors()
            ->assertSet('checkResult.status', 'no_order')
            ->assertSee(ReviewService::CHECK_MESSAGES['no_order']);

        $this->order(['status' => OrderStatus::Shipped]);
        $reviews->call('verify')->assertSet('checkResult.status', 'not_delivered');
    }

    public function test_buyer_check_is_rate_limited_per_contact(): void
    {
        $reviews = Livewire::test(ProductReviews::class, ['productId' => $this->product->id])->set('contact', '01712345678');

        foreach (range(1, 5) as $attempt) {
            $reviews->call('verify')->assertHasNoErrors();
        }

        $reviews->call('verify')->assertHasErrors(['contact' => 'Too many attempts. Please wait a minute and try again.']);
    }

    public function test_verified_buyer_writes_edits_and_deletes_a_review(): void
    {
        $this->order();

        $reviews = Livewire::test(ProductReviews::class, ['productId' => $this->product->id])
            ->call('openDialog')
            ->set('contact', '+880 1712-345678')
            ->call('verify')
            ->assertHasNoErrors()
            ->assertSet('checkResult', null)
            ->assertSee('Verified buyer — your review will appear as “Rahim U.”.');

        $reviews->set('rating', 0)->set('comment', 'short')->call('save')
            ->assertHasErrors(['rating' => 'Please choose a star rating.', 'comment' => 'Please write at least 10 characters.']);

        $reviews->set('newPhotos', [UploadedFile::fake()->image('tiny.jpg', 50, 50)])
            ->assertHasErrors(['images' => '"tiny.jpg" must be between 200 and 4096 pixels wide and tall.'])
            ->assertCount('photos', 0);

        $reviews->set('newPhotos', [UploadedFile::fake()->image('crab.jpg', 800, 600)])
            ->assertHasNoErrors('images')
            ->assertCount('photos', 1)
            ->set('rating', 5)
            ->set('comment', "Very fresh crab.\r\n\r\n\r\n\r\nWill order again.")
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('showDialog', false)
            ->assertDispatched('review-saved')
            ->assertDispatched('toast', type: 'success', message: 'Thanks! Your review is now live.')
            ->assertSee('Very fresh crab.')
            ->assertSee('Your review')
            ->assertSee('Edit your review');

        $review = ProductReview::query()->sole();
        $this->assertSame("Very fresh crab.\n\nWill order again.", $review->comment);
        $this->assertSame('01712345678', $review->reviewer_phone);
        $this->assertCount(1, $review->images);
        Storage::disk('public')->assertExists($review->images[0]);
        $this->assertSame(5.0, $this->product->refresh()->rating_avg);

        Livewire::test(ProductRating::class, ['productId' => $this->product->id, 'rating' => ['average' => 0, 'count' => 0]])
            ->dispatch('review-saved')
            ->assertSet('count', 1)
            ->assertSee('(1 review)');

        $reviews->call('openDialog', true)
            ->assertSet('keepImages', $review->images)
            ->call('removeKeptImage', $review->images[0])
            ->set('rating', 3)
            ->set('comment', 'Good, but a little small this time.')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('toast', type: 'success', message: 'Your review has been updated.');

        $oldPhoto = $review->images[0];
        $review->refresh();
        $this->assertSame(3, $review->rating);
        $this->assertNull($review->images);
        $this->assertNotNull($review->edited_at);
        Storage::disk('public')->assertMissing($oldPhoto);

        $reviews->call('openDialog')
            ->assertSee('Delete your review?')
            ->call('deleteReview')
            ->assertDispatched('toast', type: 'success', message: 'Your review has been deleted.');

        $this->assertDatabaseCount('product_reviews', 0);
        $this->assertSame(0, $this->product->refresh()->rating_count);
    }

    public function test_signed_in_customer_continues_without_typing_contact(): void
    {
        $user = User::factory()->create();
        $this->order(['user_id' => $user->id, 'customer_phone' => '01900000000']);

        $this->actingAs($user);

        Livewire::test(ProductReviews::class, ['productId' => $this->product->id])
            ->call('openDialog')
            ->assertSee('Continue as '.$user->name)
            ->call('verify', true)
            ->assertHasNoErrors()
            ->set('rating', 4)
            ->set('comment', 'Arrived well packed and cold.')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('product_reviews', ['user_id' => $user->id, 'rating' => 4]);
    }

    public function test_expired_review_session_asks_for_the_check_again(): void
    {
        $this->order();

        $reviews = Livewire::test(ProductReviews::class, ['productId' => $this->product->id])
            ->set('contact', '01712345678')
            ->call('verify');

        session()->put('review-token.'.$this->product->id, Crypt::encryptString(json_encode([
            'p' => $this->product->id, 'u' => null, 'ph' => '01712345678', 'em' => null, 'exp' => now()->subMinute()->timestamp,
        ])));

        $reviews->set('rating', 5)->set('comment', 'This should not be saved.')->call('save')
            ->assertDispatched('toast', type: 'error', message: ReviewService::EXPIRED_MESSAGE)
            ->assertSee('Phone number or email');

        $this->assertDatabaseCount('product_reviews', 0);
    }

    public function test_review_list_filters_and_summary(): void
    {
        $this->order();
        $this->order(['customer_phone' => '01812345678', 'customer_name' => 'Karim Mia']);
        $service = app(ReviewService::class);
        $service->create($this->product, $service->identityFor('01712345678', null), ['rating' => 5, 'comment' => 'Best crab I have had.'], [UploadedFile::fake()->image('a.jpg', 400, 400)]);
        $service->create($this->product->refresh(), $service->identityFor('01812345678', null), ['rating' => 2, 'comment' => 'Too small for the price.'], []);

        Livewire::test(ProductReviews::class, ['productId' => $this->product->id])
            ->assertSee('All (2)')
            ->assertSee('With photos (1)')
            ->assertSee('Best crab I have had.')
            ->assertSee('Too small for the price.')
            ->assertSee('Karim M.')
            ->call('setRatingFilter', 2)
            ->assertSee('2 star · clear')
            ->assertDontSee('Best crab I have had.')
            ->call('clearFilters')
            ->call('togglePhotos')
            ->assertSee('Best crab I have had.')
            ->assertDontSee('Too small for the price.')
            ->call('clearFilters')
            ->set('sort', 'lowest')
            ->assertSeeInOrder(['Too small for the price.', 'Best crab I have had.']);
    }

    private function order(array $attributes = []): Order
    {
        static $sequence = 0;
        $sequence++;
        $variant = $this->product->variants()->first();

        $order = Order::query()->create([
            'order_number' => 'MCPAGE'.str_pad((string) $sequence, 6, '0', STR_PAD_LEFT),
            'customer_name' => 'Rahim Uddin',
            'customer_email' => null,
            'customer_phone' => '01712345678',
            'shipping_address' => ['address' => 'House 1, Road 2', 'city' => 'Dhaka'],
            'shipping_method_title' => 'Inside Dhaka',
            'currency' => 'BDT',
            'subtotal' => 500,
            'shipping_cost' => 60,
            'discount' => 0,
            'total' => 560,
            'payment_method' => 'cod',
            'payment_status' => 'paid',
            'status' => OrderStatus::Delivered,
            'delivered_at' => now(),
            ...$attributes,
        ]);

        $order->items()->create([
            'product_id' => $this->product->id,
            'product_variant_id' => $variant->id,
            'product_name' => $this->product->name,
            'product_slug' => $this->product->slug,
            'unit_price' => 500,
            'quantity' => 1,
            'line_total' => 500,
        ]);

        return $order;
    }
}
