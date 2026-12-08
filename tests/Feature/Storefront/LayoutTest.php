<?php

namespace Tests\Feature\Storefront;

use App\Livewire\CartManager;
use App\Livewire\NewsletterSignup;
use App\Livewire\SearchBox;
use App\Models\Category;
use App\Models\NewsletterSubscriber;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use App\Services\NewsletterService;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(SettingsService::class)->syncDefaults();
    }

    public function test_layout_renders_header_nav_and_footer_from_settings(): void
    {
        app(SettingsService::class)->update([
            'contact_phone' => '+880 1700-000000',
            'social_links' => ['facebook' => 'https://facebook.com/mangrove-test'],
            'free_shipping_threshold' => 2000,
            'site_tagline' => 'Straight from the Sundarbans.',
        ]);
        Category::factory()->create(['name' => 'Honey Jars']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Free home delivery on orders over 2,000.00', false)
            ->assertSee('+880 1700-000000')
            ->assertSee('Copy phone number')
            ->assertSee('Browse categories')
            ->assertSee('Honey Jars')
            ->assertSee('Today&apos;s offers', false)
            ->assertSee('Straight from the Sundarbans.')
            ->assertSee('https://facebook.com/mangrove-test', false)
            ->assertSee('Sign in / Register')
            ->assertSee('"@type":"OnlineStore"', false)
            ->assertSeeLivewire(SearchBox::class)
            ->assertSeeLivewire(NewsletterSignup::class);
    }

    public function test_main_nav_marks_the_current_page(): void
    {
        $html = $this->get(route('about'))->assertOk()->getContent();
        $current = fn (string $url) => '#href="'.preg_quote($url, '#').'"\s+wire:navigate\s+aria-current="page"#';

        $this->assertMatchesRegularExpression($current(route('about')), $html);
        $this->assertDoesNotMatchRegularExpression($current(route('home')), $html);
    }

    public function test_header_shows_cart_count_and_customer_greeting(): void
    {
        $product = Product::factory()->withVariant(250)->create();
        $customer = User::factory()->create([
            'name' => 'Rahim Uddin',
            'avatar' => 'https://lh3.googleusercontent.com/a/rahim.png',
        ]);

        $response = $this->actingAs($customer)
            ->withSession([CartService::SESSION_KEY => [
                $product->variants->first()->id => [
                    'variant_id' => $product->variants->first()->id, 'product_id' => $product->id, 'slug' => $product->slug,
                    'name' => $product->name, 'variant_title' => null, 'image' => null, 'price' => 250.0, 'stock' => 10, 'quantity' => 3,
                ],
            ]])
            ->get('/');

        $response
            ->assertOk()
            ->assertSee('Hi, Rahim')
            ->assertSee('My account')
            ->assertSee('https://lh3.googleusercontent.com/a/rahim.png', false)
            ->assertSee('3 items')
            ->assertSee('750.00', false)
            ->assertSee('x-on:cart-updated.window', false)
            ->assertSee('aria-label="Cart"', false)
            ->assertSeeLivewire(CartManager::class);

        // Header cart links to the cart page (drawer opens only after add-to-cart).
        $this->assertMatchesRegularExpression(
            '/<a[^>]+href="[^"]*\/cart"[^>]*aria-label="Cart"/s',
            $response->getContent(),
        );
    }

    public function test_staff_see_the_dashboard_instead_of_the_customer_account(): void
    {
        $this->actingAs(User::factory()->admin()->create(['name' => 'Ayesha Khan']))
            ->get('/')
            ->assertOk()
            ->assertSee('Open dashboard')
            ->assertDontSee('My orders');
    }

    public function test_search_box_lists_matching_products_and_categories(): void
    {
        $honey = Category::factory()->create(['name' => 'Honey']);
        Product::factory()->withVariant()->for($honey)->create(['name' => 'Khalisha Flower Honey']);
        Product::factory()->withVariant()->create(['name' => 'Golda Prawn']);

        Livewire::test(SearchBox::class)
            ->assertDontSee('Golda Prawn')
            ->set('opened', true)
            ->assertSee('Trending products')
            ->assertSee('Golda Prawn')
            ->set('query', 'honey')
            ->assertSee('Matching categories')
            ->assertSeeHtml('<mark class="rounded-sm bg-primary/15 font-semibold text-primary">Honey</mark>')
            ->assertSee('1 product')
            ->assertDontSee('Golda Prawn');
    }

    public function test_search_box_reports_no_results(): void
    {
        Product::factory()->withVariant()->create(['name' => 'Golda Prawn']);

        Livewire::test(SearchBox::class)
            ->set('opened', true)
            ->set('query', 'zzz')
            ->assertSee('No results for “zzz”', false)
            ->assertDontSee('Golda Prawn');
    }

    public function test_newsletter_subscribes_a_normalized_address(): void
    {
        Livewire::test(NewsletterSignup::class)
            ->set('email', '  Reader@Example.COM ')
            ->call('subscribe')
            ->assertHasNoErrors()
            ->assertSet('subscribed', true)
            ->assertSee('Thanks for subscribing!');

        $this->assertDatabaseHas('newsletter_subscribers', ['email' => 'reader@example.com', 'source' => 'footer', 'status' => 'subscribed']);
    }

    public function test_newsletter_resubscribes_an_existing_address_without_duplicating_it(): void
    {
        NewsletterSubscriber::query()->create(['email' => 'reader@example.com', 'status' => 'unsubscribed', 'source' => 'checkout', 'unsubscribed_at' => now()]);

        Livewire::test(NewsletterSignup::class)
            ->set('email', 'reader@example.com')
            ->call('subscribe')
            ->assertSet('subscribed', true);

        $this->assertSame(1, NewsletterSubscriber::query()->count());
        $this->assertDatabaseHas('newsletter_subscribers', ['email' => 'reader@example.com', 'status' => 'subscribed', 'source' => 'checkout', 'unsubscribed_at' => null]);
    }

    public function test_newsletter_rejects_invalid_addresses(): void
    {
        foreach (['', 'not-an-email', 'reader@example'] as $email) {
            Livewire::test(NewsletterSignup::class)
                ->set('email', $email)
                ->call('subscribe')
                ->assertHasErrors('email')
                ->assertSet('subscribed', false)
                ->assertSee('Please enter a valid email address.');
        }

        $this->assertSame(0, NewsletterSubscriber::query()->count());
    }

    public function test_newsletter_is_rate_limited(): void
    {
        foreach (range(1, 5) as $attempt) {
            Livewire::test(NewsletterSignup::class)->set('email', "reader{$attempt}@example.com")->call('subscribe')->assertHasNoErrors();
        }

        Livewire::test(NewsletterSignup::class)
            ->set('email', 'reader6@example.com')
            ->call('subscribe')
            ->assertHasErrors('email')
            ->assertSee('Too many attempts. Please try again in a minute.');

        $this->assertDatabaseMissing('newsletter_subscribers', ['email' => 'reader6@example.com']);
    }

    public function test_newsletter_api_shares_the_subscription_rules(): void
    {
        $this->postJson('/api/v1/newsletter', ['email' => ' API@Example.com', 'source' => 'popup'])
            ->assertOk()
            ->assertJsonPath('message', NewsletterService::SUCCESS_MESSAGE);
        $this->postJson('/api/v1/newsletter', ['email' => 'api@example.com'])->assertOk();
        $this->postJson('/api/v1/newsletter', ['email' => 'nope'])->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->assertSame(1, NewsletterSubscriber::query()->count());
        $this->assertDatabaseHas('newsletter_subscribers', ['email' => 'api@example.com', 'source' => 'popup']);
    }

    public function test_unknown_page_renders_the_html_404_inside_the_layout(): void
    {
        $this->get('/this-page-does-not-exist')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'text/html; charset=utf-8')
            ->assertSee('Page not found')
            ->assertSee('Browse products')
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee('Browse categories');
    }

    public function test_unknown_api_route_still_returns_json(): void
    {
        $this->get('/api/v1/nope')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('message', 'The route api/v1/nope could not be found.');
    }
}
