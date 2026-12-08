<?php

namespace Tests\Feature\Storefront;

use App\Enums\PaymentStatus;
use App\Livewire\CartManager;
use App\Livewire\OrderPaymentPanel;
use App\Livewire\Pages\Account\OrderDetail;
use App\Livewire\Pages\Cart;
use App\Livewire\Pages\Checkout;
use App\Livewire\Pages\TrackOrder;
use App\Models\Order;
use App\Models\PaymentAccount;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class CheckoutFlowTest extends TestCase
{
    use RefreshDatabase;

    protected ShippingMethod $shipping;

    protected ProductVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->shipping = ShippingMethod::factory()->create(['title' => 'Inside Dhaka', 'price' => 80]);
        $this->variant = Product::factory()->withVariant(250, 10)->create(['name' => 'Sundarbans Honey'])->variants->first();
    }

    public function test_cart_page_lists_items_and_updates_quantities(): void
    {
        $cart = app(CartService::class);
        $cart->add($this->variant->id, 2);

        $this->get('/cart')
            ->assertOk()
            ->assertSee('Shopping cart')
            ->assertSee('You have 2 items in your cart.')
            ->assertSee('Sundarbans Honey')
            ->assertSee('<meta name="robots" content="noindex', false);

        Livewire::test(Cart::class)
            ->set("quantities.{$this->variant->id}", 4)
            ->assertDispatched('cart-updated', count: 4, subtotal: '1,000.00 ৳')
            ->assertSee('You have 4 items in your cart.')
            ->call('remove', $this->variant->id)
            ->assertDispatched('cart-updated', count: 0)
            ->assertSee('Your cart is empty');

        $this->assertTrue($cart->isEmpty());
    }

    public function test_cart_drawer_opens_on_add_lists_items_and_quantity_edits_do_not_open_it(): void
    {
        $cart = app(CartService::class);

        Livewire::test(CartManager::class)
            ->assertSet('open', false)
            ->dispatch('cart-add', variantId: $this->variant->id, quantity: 2, slug: 'sundarbans-honey')
            ->assertSet('open', true)
            ->assertSee('Your cart')
            ->assertSee('Sundarbans Honey')
            ->assertSee('View all categories')
            ->set('open', false)
            ->set("quantities.{$this->variant->id}", 4)
            ->assertSet('open', false)
            ->assertDispatched('cart-updated', count: 4, subtotal: '1,000.00 ৳')
            ->call('remove', $this->variant->id)
            ->assertDispatched('cart-updated', count: 0)
            ->assertSee('Your cart is empty');

        $this->assertTrue($cart->isEmpty());
    }

    public function test_cart_selection_updates_subtotal_and_blocks_empty_checkout(): void
    {
        $other = Product::factory()->withVariant(100, 5)->create(['name' => 'Golda Prawn'])->variants->first();
        $cart = app(CartService::class);
        $cart->add($this->variant->id);
        $cart->add($other->id);

        Livewire::test(Cart::class)
            ->assertSee('2 of 2 selected')
            ->assertSee('Deselect all')
            ->call('toggleSelected', $other->id)
            ->assertSee('1 of 2 selected')
            ->assertSee('250.00')
            ->assertSee('Order summary')
            ->assertSee('Estimated total')
            ->call('deselectAll')
            ->assertSee('0 of 2 selected')
            ->assertDontSee('Order summary');

        $this->assertFalse($cart->hasSelectedItems());
    }

    public function test_cart_page_shows_delivery_coupon_and_estimated_total(): void
    {
        $this->variant->product->update(['shipping_cost' => 20]);
        app(SettingsService::class)->update([
            'coupon_code' => 'SAVE10',
            'coupon_type' => 'percent',
            'coupon_value' => 10,
        ]);
        app(CartService::class)->add($this->variant->id, 2);

        // Subtotal 500 + method 80 + extra 40 = 120 delivery → 620 with delivery; 10% coupon → 570.
        Livewire::test(Cart::class)
            ->assertSee('Order summary')
            ->assertSee('Coupon code')
            ->assertSee('Products')
            ->assertSee('Estimated total')
            ->assertDontSee('Without delivery')
            ->assertDontSee('With delivery')
            ->assertSee('500.00 ৳')
            ->assertSee('120.00 ৳')
            ->assertSee('620.00 ৳')
            ->assertSee('Delivery is confirmed on checkout')
            ->assertSet('includeDelivery', true)
            ->call('toggleDelivery')
            ->assertSet('includeDelivery', false)
            ->assertSee('500.00 ৳')
            ->call('toggleDelivery')
            ->assertSet('includeDelivery', true)
            ->set('coupon', 'SAVE10')
            ->call('applyCoupon')
            ->assertHasNoErrors()
            ->assertSet('appliedCoupon', 'SAVE10')
            ->assertSet('includeCoupon', true)
            ->assertDontSee('Without coupon')
            ->assertSee('- 50.00 ৳')
            ->assertSee('570.00 ৳')
            ->call('toggleCoupon')
            ->assertSet('includeCoupon', false)
            ->assertSee('620.00 ৳');

        $this->assertSame('SAVE10', session(CartService::SESSION_COUPON_KEY));

        // Checkout always prices delivery for the selected method (cart toggle does not skip it).
        Livewire::test(Checkout::class)
            ->assertSet('appliedCoupon', 'SAVE10')
            ->assertSee('Coupon SAVE10 applied')
            ->assertSee('120.00 ৳')
            ->assertSee('570.00 ৳');
    }

    public function test_cart_drawer_does_not_show_delivery_or_coupon(): void
    {
        app(CartService::class)->add($this->variant->id, 2);

        Livewire::test(CartManager::class)
            ->assertSee('Your cart')
            ->assertSee('Subtotal')
            ->assertSee('500.00 ৳')
            ->assertDontSee('Coupon code')
            ->assertDontSee('Estimated total')
            ->assertDontSee('Delivery');
    }

    public function test_checkout_orders_only_selected_items_and_keeps_the_rest(): void
    {
        $kept = Product::factory()->withVariant(100, 5)->create(['name' => 'Golda Prawn'])->variants->first();
        $cart = app(CartService::class);
        $cart->add($this->variant->id, 2);
        $cart->add($kept->id);
        $cart->toggleSelected($kept->id);

        $this->get('/checkout')
            ->assertOk()
            ->assertSee('580.00 ৳');

        Livewire::test(Checkout::class)
            ->assertSee('Sundarbans Honey')
            ->assertDontSee('Golda Prawn')
            ->set('address.name', 'Rahim Uddin')
            ->set('address.phone', '01700000000')
            ->set('address.full_address', 'House 1, Road 2, Dhanmondi')
            ->call('placeOrder')
            ->assertHasNoErrors()
            ->assertDispatched('cart-updated', count: 1, subtotal: '100.00 ৳')
            ->assertRedirect(route('order-success', ['number' => Order::query()->value('order_number')]));

        $order = Order::query()->sole();
        $this->assertSame('580.00', $order->total);
        $this->assertSame(1, $order->items()->count());
        $this->assertSame($this->variant->id, $order->items()->value('product_variant_id'));

        $this->assertFalse($cart->isEmpty());
        $this->assertSame([$kept->id], array_column($cart->items(), 'variant_id'));
        $this->assertSame(8, $this->variant->fresh()->stock);
        $this->assertSame(5, $kept->fresh()->stock);
    }

    public function test_cart_refresh_drops_unavailable_items_and_tells_the_customer(): void
    {
        $cart = app(CartService::class);
        $cart->add($this->variant->id);
        $gone = Product::factory()->withVariant(100, 5)->create(['name' => 'Golda Prawn'])->variants->first();
        $cart->add($gone->id);
        $gone->product->update(['status' => 'draft']);

        Livewire::test(Cart::class)
            ->assertDispatched('toast', description: 'Golda Prawn')
            ->assertDispatched('cart-updated', count: 1)
            ->assertDontSee('Golda Prawn')
            ->call('clear')
            ->assertSee('Your cart is empty');
    }

    public function test_checkout_with_an_empty_cart_shows_the_empty_state(): void
    {
        $this->get('/checkout')
            ->assertOk()
            ->assertSee('Your cart is empty')
            ->assertSee('Add some products before checking out.');
    }

    public function test_checkout_quantity_changes_use_catalog_prices(): void
    {
        $cart = app(CartService::class);
        $cart->add($this->variant->id, 1);

        Livewire::test(Checkout::class)
            ->assertSee('250.00 ৳ each')
            ->assertSee('330.00 ৳')
            ->set("quantities.{$this->variant->id}", 3)
            ->assertDispatched('cart-updated', count: 3, subtotal: '750.00 ৳')
            ->assertSee('750.00 ৳')
            ->assertSee('830.00 ৳')
            ->set('address.name', 'Rahim Uddin')
            ->set('address.phone', '01700000000')
            ->set('address.full_address', 'House 1, Road 2, Dhanmondi')
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::query()->sole();
        $this->assertSame('750.00', $order->subtotal);
        $this->assertSame('830.00', $order->total);
        $this->assertSame('250.00', $order->items()->value('unit_price'));
        $this->assertSame(3, $order->items()->value('quantity'));
        $this->assertTrue($cart->isEmpty());
    }

    public function test_checkout_ignores_tampered_client_prices(): void
    {
        $order = app(CheckoutService::class)->place([
            'items' => [[
                'variant_id' => $this->variant->id,
                'quantity' => 2,
                'price' => 1,
                'unit_price' => 1,
                'line_total' => 2,
            ]],
            'shipping_method_id' => $this->shipping->id,
            'payment_method' => 'cod',
            'address' => ['name' => 'Rahim Uddin', 'phone' => '01700000000', 'full_address' => 'House 1'],
        ], null);

        $this->assertSame('500.00', $order->subtotal);
        $this->assertSame('580.00', $order->total);
        $this->assertSame('250.00', $order->items()->value('unit_price'));
    }

    public function test_checkout_quote_includes_product_delivery_extras_when_throttled(): void
    {
        $this->variant->product->update(['shipping_cost' => 20]);
        app(CartService::class)->add($this->variant->id, 2);

        // Exhaust the soft quote limiter; display must still include product extras (80 + 40).
        $key = 'checkout-quote:'.request()->ip();
        foreach (range(1, 60) as $attempt) {
            RateLimiter::hit($key, 60);
        }

        Livewire::test(Checkout::class)
            ->assertSee('120.00 ৳')
            ->assertSee('620.00 ৳');
    }

    public function test_checkout_applies_and_clears_a_coupon(): void
    {
        app(SettingsService::class)->update([
            'coupon_code' => 'SAVE10',
            'coupon_type' => 'percent',
            'coupon_value' => 10,
        ]);
        app(CartService::class)->add($this->variant->id, 2);

        Livewire::test(Checkout::class)
            ->assertSee('Coupon code')
            ->set('coupon', 'wrong')
            ->call('applyCoupon')
            ->assertHasErrors(['coupon'])
            ->assertSet('appliedCoupon', null)
            ->set('coupon', 'save10')
            ->call('applyCoupon')
            ->assertHasNoErrors()
            ->assertSet('appliedCoupon', 'SAVE10')
            ->assertSee('Coupon SAVE10 applied')
            ->assertSee('- 50.00 ৳')
            ->assertSee('530.00 ৳')
            ->call('clearCoupon')
            ->assertSet('appliedCoupon', null)
            ->assertDontSee('Coupon SAVE10 applied')
            ->set('coupon', 'SAVE10')
            ->call('applyCoupon')
            ->set('address.name', 'Rahim Uddin')
            ->set('address.phone', '01700000000')
            ->set('address.full_address', 'House 1, Road 2, Dhanmondi')
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::query()->sole();
        $this->assertSame('500.00', $order->subtotal);
        $this->assertSame('50.00', $order->discount);
        $this->assertSame('530.00', $order->total);
    }

    public function test_checkout_validates_the_address_and_keeps_the_cart(): void
    {
        app(CartService::class)->add($this->variant->id);

        Livewire::test(Checkout::class)
            ->set('address.phone', 'not a phone')
            ->call('placeOrder')
            ->assertHasErrors(['address.name', 'address.phone', 'address.full_address'])
            ->assertDispatched('toast', message: 'Please fix the highlighted fields.');

        $this->assertDatabaseCount('orders', 0);
        $this->assertFalse(app(CartService::class)->isEmpty());
    }

    public function test_guest_places_an_order_which_clears_the_cart_and_shows_on_the_success_page(): void
    {
        app(CartService::class)->add($this->variant->id, 2);

        $this->get('/checkout')->assertOk()->assertSee('Inside Dhaka')->assertSee('580.00 ৳');

        Livewire::test(Checkout::class)
            ->assertSet('addressChoice', Checkout::NEW_ADDRESS)
            ->set('address.name', 'Rahim Uddin')
            ->set('address.phone', '01700000000')
            ->set('address.full_address', 'House 1, Road 2, Dhanmondi')
            ->set('note', 'Call before delivery')
            ->call('placeOrder')
            ->assertHasNoErrors()
            ->assertDispatched('cart-updated', count: 0)
            ->assertRedirect(route('order-success', ['number' => Order::query()->value('order_number')]));

        $order = Order::query()->sole();
        $this->assertSame('580.00', $order->total);
        $this->assertNull($order->user_id);
        $this->assertSame('Call before delivery', $order->customer_note);
        $this->assertSame(8, $this->variant->fresh()->stock);
        $this->assertTrue(app(CartService::class)->isEmpty());

        $this->get(route('order-success', ['number' => $order->order_number]))
            ->assertOk()
            ->assertSee('Thank you for your order!')
            ->assertSee($order->order_number)
            ->assertSee('We will call you shortly to confirm it.')
            ->assertSee('House 1, Road 2, Dhanmondi')
            ->assertSee(route('track-order', ['number' => $order->order_number]), false);

        $this->get(route('order-success', ['number' => 'MC000000OTHER']))
            ->assertOk()
            ->assertDontSee('House 1, Road 2, Dhanmondi');
    }

    public function test_signed_in_customer_is_prefilled_and_can_check_out_with_a_saved_address(): void
    {
        $user = User::factory()->create(['name' => 'Karim', 'phone' => '01811111111']);
        $saved = $user->addresses()->create([
            'name' => 'Karim', 'phone' => '01811111111', 'full_address' => 'Saved Street 9', 'is_default' => true,
        ]);
        app(CartService::class)->add($this->variant->id);

        Livewire::actingAs($user)->test(Checkout::class)
            ->assertSet('address.name', 'Karim')
            ->assertSet('address.phone', '01811111111')
            ->assertSet('addressChoice', (string) $saved->id)
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::query()->sole();
        $this->assertSame($user->id, $order->user_id);
        $this->assertSame('Saved Street 9', $order->shipping_address['full_address']);

        $this->actingAs($user)
            ->get(route('order-success', ['number' => $order->order_number]))
            ->assertSee(route('account.orders.show', ['orderNumber' => $order->order_number]), false);
    }

    public function test_signed_in_customer_can_save_a_new_address(): void
    {
        $user = User::factory()->create();
        app(CartService::class)->add($this->variant->id);

        Livewire::actingAs($user)->test(Checkout::class)
            ->set('address.phone', '01811111111')
            ->set('address.full_address', 'New Road 1')
            ->call('placeOrder')
            ->assertHasNoErrors();

        $this->assertSame('New Road 1', $user->addresses()->sole()->full_address);
    }

    public function test_checkout_stores_an_exact_delivery_location_pin(): void
    {
        $user = User::factory()->create();
        app(CartService::class)->add($this->variant->id);

        Livewire::actingAs($user)->test(Checkout::class)
            ->set('addressChoice', Checkout::NEW_ADDRESS)
            ->set('address.name', 'Rahim')
            ->set('address.phone', '01700000000')
            ->set('address.full_address', 'House 12, Road 4')
            ->set('saveAddress', true)
            ->call('setLocation', 23.810331, 90.412521)
            ->assertSet('address.latitude', 23.810331)
            ->assertSet('address.longitude', 90.412521)
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::query()->sole();
        $this->assertEqualsWithDelta(23.810331, (float) $order->shipping_address['latitude'], 0.000001);
        $this->assertEqualsWithDelta(90.412521, (float) $order->shipping_address['longitude'], 0.000001);

        $saved = $user->addresses()->sole();
        $this->assertEqualsWithDelta(23.810331, (float) $saved->latitude, 0.000001);
        $this->assertEqualsWithDelta(90.412521, (float) $saved->longitude, 0.000001);
    }

    public function test_wallet_checkout_needs_payment_details_and_records_the_payment(): void
    {
        $account = PaymentAccount::factory()->create(['account_number' => '01711111111']);
        app(CartService::class)->add($this->variant->id);

        $component = Livewire::test(Checkout::class)
            ->set('payment', 'bkash')
            ->assertSee('01711-111111')
            ->assertSee('Last 3 digits of your bKash number')
            ->assertSee('Use my current location')
            ->assertSet('wallet.account_id', $account->id)
            ->set('address.name', 'Rahim')
            ->set('address.phone', '01700000000')
            ->set('address.full_address', 'House 1')
            ->call('placeOrder')
            ->assertHasErrors(['transaction_id', 'payment_sender_number'])
            ->assertDispatched('toast', message: 'Please enter your payment details.');

        $this->assertDatabaseCount('orders', 0);

        $component
            ->set('wallet.sender_number', '22')
            ->call('placeOrder')
            ->assertHasErrors(['payment_sender_number']);

        $component
            ->set('wallet.sender_number', '222')
            ->set('wallet.transaction_id', '')
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::query()->with('latestPayment')->sole();
        $this->assertSame(PaymentStatus::Verifying, $order->payment_status);
        $this->assertSame('', (string) $order->latestPayment->transaction_id);
        $this->assertSame('222', $order->latestPayment->sender_number);

        $this->get(route('order-success', ['number' => $order->order_number]))
            ->assertSee('We are verifying your bKash payment');
    }

    public function test_out_of_stock_items_are_reported_at_checkout(): void
    {
        app(CartService::class)->add($this->variant->id, 3);

        $component = Livewire::test(Checkout::class);
        $this->variant->update(['stock' => 2]);

        $component
            ->set('address.name', 'Rahim')
            ->set('address.phone', '01700000000')
            ->set('address.full_address', 'House 1')
            ->call('placeOrder')
            ->assertSee('Only 2 unit(s) of Sundarbans Honey');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_guests_track_an_order_by_number_and_phone(): void
    {
        $order = $this->placeOrder();

        $this->get(route('track-order', ['number' => $order->order_number]))
            ->assertOk()
            ->assertSee('Track your order');

        Livewire::withQueryParams(['number' => $order->order_number])
            ->test(TrackOrder::class)
            ->assertSet('orderNumber', $order->order_number);

        Livewire::test(TrackOrder::class)
            ->set('orderNumber', $order->order_number)
            ->set('phone', '01999999999')
            ->call('track')
            ->assertSee("We couldn't find an order with that number and phone.")
            ->set('phone', '01700000000')
            ->call('track')
            ->assertSet('trackedOrderId', $order->id)
            ->assertSee('Placed on')
            ->assertSee('Sundarbans Honey');

        Livewire::test(TrackOrder::class)
            ->set('orderNumber', '<script>')
            ->set('phone', 'abc')
            ->call('track')
            ->assertHasErrors(['orderNumber', 'phone']);
    }

    public function test_tracking_is_rate_limited(): void
    {
        $component = Livewire::test(TrackOrder::class)->set('orderNumber', 'MC1')->set('phone', '01700000000');

        foreach (range(1, 20) as $attempt) {
            $component->call('track');
        }

        $component->call('track')->assertSee('Too Many Attempts.');
    }

    public function test_order_detail_is_only_visible_to_its_owner(): void
    {
        $owner = User::factory()->create();
        $order = $this->placeOrder($owner);

        $this->get(route('account.orders.show', $order->order_number))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('account.orders.show', $order->order_number))
            ->assertNotFound();

        $this->actingAs($owner)
            ->get(route('account.orders.show', $order->order_number))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Back to orders')
            ->assertSee('Cancel order')
            ->assertSee('<meta name="robots" content="noindex', false);

        Livewire::actingAs($owner)->test(OrderDetail::class, ['orderNumber' => $order->order_number])
            ->call('cancel')
            ->assertDispatched('toast', message: 'Your order has been cancelled.')
            ->assertSee('This order has been cancelled.');

        $this->assertSame('cancelled', $order->fresh()->status->value);
        $this->assertSame(10, $this->variant->fresh()->stock);
    }

    public function test_guest_submits_a_wallet_payment_from_the_tracking_page(): void
    {
        $account = PaymentAccount::factory()->create();
        $order = $this->placeOrder();
        $order->forceFill(['payment_method' => 'bkash', 'payment_status' => PaymentStatus::Failed])->save();

        Livewire::test(OrderPaymentPanel::class, ['orderNumber' => $order->order_number, 'phone' => '01700000000'])
            ->assertSee('Complete your payment')
            ->call('submit')
            ->assertHasErrors(['transaction_id', 'payment_sender_number'])
            ->set('wallet.transaction_id', 'TRX123456')
            ->set('wallet.sender_number', '')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertDispatched('order-updated')
            ->assertDispatched('toast', message: 'Thanks! We will verify your payment shortly.');

        $order->refresh()->load('latestPayment');
        $this->assertSame(PaymentStatus::Verifying, $order->payment_status);
        $this->assertSame($account->id, $order->latestPayment->payment_account_id);
        $this->assertSame('TRX123456', $order->latestPayment->transaction_id);
        $this->assertNull($order->latestPayment->sender_number);
    }

    public function test_payment_panel_requires_the_order_phone_or_owner(): void
    {
        PaymentAccount::factory()->create();
        $order = $this->placeOrder();
        $order->forceFill(['payment_method' => 'bkash'])->save();

        Livewire::test(OrderPaymentPanel::class, ['orderNumber' => $order->order_number, 'phone' => '01999999999'])
            ->assertStatus(404);

        Livewire::actingAs(User::factory()->create())
            ->test(OrderPaymentPanel::class, ['orderNumber' => $order->order_number])
            ->assertStatus(404);
    }

    protected function placeOrder(?User $user = null): Order
    {
        return app(CheckoutService::class)->place([
            'items' => [['variant_id' => $this->variant->id, 'quantity' => 1]],
            'shipping_method_id' => $this->shipping->id,
            'payment_method' => 'cod',
            'address' => ['name' => 'Rahim Uddin', 'phone' => '01700000000', 'full_address' => 'House 1'],
        ], $user);
    }
}
