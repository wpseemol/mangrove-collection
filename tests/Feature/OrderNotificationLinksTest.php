<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\User;
use App\Notifications\NewOrderReceived;
use App\Notifications\OrderPlaced;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderNotificationLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_email_links_to_the_account_order_page(): void
    {
        $order = $this->order(['user_id' => User::factory()->create()->id]);

        $this->assertSame(
            route('account.orders.show', 'MC261207ABCDEF'),
            (new OrderPlaced($order))->toMail($order)->actionUrl,
        );
    }

    public function test_guest_email_links_to_order_tracking(): void
    {
        $order = $this->order();

        $this->assertSame(
            route('track-order', ['number' => 'MC261207ABCDEF']),
            (new OrderPlaced($order))->toMail($order)->actionUrl,
        );
    }

    public function test_staff_email_links_to_the_dashboard_order(): void
    {
        $order = $this->order();

        $this->assertSame(
            url('/dashboard/orders/'.$order->id),
            (new NewOrderReceived($order))->toMail($order)->actionUrl,
        );
    }

    public function test_obsolete_url_settings_are_gone(): void
    {
        app(SettingsService::class)->syncDefaults();

        $this->getJson('/api/v1/settings')
            ->assertOk()
            ->assertJsonMissingPath('data.storefront_url');

        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson('/api/v1/admin/settings')
            ->assertOk()
            ->assertJsonMissingPath('data.general.storefront_url')
            ->assertJsonMissingPath('data.general.dashboard_url');

        $this->putJson('/api/v1/admin/settings', ['settings' => ['dashboard_url' => 'https://dashboard.example.com']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('settings.dashboard_url');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function order(array $attributes = []): Order
    {
        $order = new Order([
            'order_number' => 'MC261207ABCDEF',
            'customer_name' => 'Rahim',
            'customer_phone' => '01700000000',
            'currency' => 'BDT',
            'subtotal' => 500,
            'shipping_cost' => 80,
            'total' => 580,
            'payment_method' => PaymentMethod::CashOnDelivery,
            ...$attributes,
        ]);
        $order->id = 42;
        $order->setRelation('items', collect());

        return $order;
    }
}
