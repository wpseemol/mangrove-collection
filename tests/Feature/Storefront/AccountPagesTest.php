<?php

namespace Tests\Feature\Storefront;

use App\Enums\OrderStatus;
use App\Livewire\Pages\Account\Addresses;
use App\Livewire\Pages\Account\Orders;
use App\Livewire\Pages\Account\Overview;
use App\Livewire\Pages\Account\Settings;
use App\Models\Address;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AccountPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login_and_come_back_afterwards(): void
    {
        $this->get('/account/addresses')->assertRedirect(route('login'));

        $this->assertSame(url('/account/addresses'), session('url.intended'));
    }

    public function test_account_pages_render_noindex_inside_the_account_shell(): void
    {
        $this->actingAs(User::factory()->create(['name' => 'Rahim Uddin', 'email' => 'rahim@example.com']));

        foreach (['/account' => 'Hello, Rahim!', '/account/orders' => 'My orders', '/account/addresses' => 'Saved addresses', '/account/settings' => 'Account settings'] as $url => $text) {
            $this->get($url)
                ->assertOk()
                ->assertSee($text)
                ->assertSee('rahim@example.com')
                ->assertSee('Log out')
                ->assertSee('<meta name="robots" content="noindex, follow">', false);
        }
    }

    public function test_staff_are_sent_to_the_dashboard(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/account')->assertRedirect(route('dashboard'));
    }

    public function test_deactivated_users_are_signed_out(): void
    {
        $this->actingAs(User::factory()->create(['is_active' => false]));

        $this->get('/account')->assertForbidden();
        $this->assertGuest('web');
    }

    public function test_overview_and_orders_list_the_customers_orders(): void
    {
        $user = User::factory()->create();
        $this->createOrder($user, 'MC000001');
        $this->createOrder(User::factory()->create(), 'MC999999');

        $this->actingAs($user);

        Livewire::test(Overview::class)
            ->assertViewHas('ordersCount', 1)
            ->assertSee('MC000001')
            ->assertSee(route('account.orders.show', 'MC000001'))
            ->assertDontSee('MC999999');

        Livewire::test(Orders::class)
            ->assertSee('MC000001')
            ->assertSee('560.00 ৳')
            ->assertDontSee('MC999999');
    }

    public function test_empty_order_history_shows_the_empty_state(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(Orders::class)->assertSee('No orders yet')->assertSee('Start shopping');
    }

    public function test_addresses_can_be_created_edited_made_default_and_deleted(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $component = Livewire::test(Addresses::class)
            ->call('create')
            ->assertSet('showForm', true)
            ->assertSet('isDefault', true)
            ->set('label', 'Home')
            ->set('address.name', 'Rahim')
            ->set('address.phone', '01712345678')
            ->set('address.city', 'Khulna')
            ->set('address.full_address', 'House 1, Road 2')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('showForm', false)
            ->assertDispatched('toast', type: 'success', message: 'Address saved.');

        $home = $user->addresses()->sole();
        $this->assertTrue($home->is_default);
        $this->assertNull($home->email);

        $component->call('create')
            ->assertSet('isDefault', false)
            ->set('address.name', 'Rahim')
            ->set('address.phone', '01712345678')
            ->set('address.full_address', 'Office road')
            ->call('save')
            ->assertHasNoErrors();

        $office = $user->addresses()->whereKeyNot($home->id)->sole();
        $this->assertFalse($office->is_default);

        $component->call('edit', $office->id)
            ->assertSet('address.full_address', 'Office road')
            ->set('label', 'Office')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame('Office', $office->fresh()->label);

        $component->call('makeDefault', $office->id);
        $this->assertTrue($office->fresh()->is_default);
        $this->assertFalse($home->fresh()->is_default);

        $component->call('delete', $office->id)->assertDispatched('toast', type: 'success', message: 'Address removed.');
        $this->assertModelMissing($office);
        $this->assertTrue($home->fresh()->is_default);
    }

    public function test_address_form_validates_and_other_users_addresses_are_off_limits(): void
    {
        $user = User::factory()->create();
        $foreign = Address::query()->create([
            'user_id' => User::factory()->create()->id,
            'name' => 'Someone',
            'phone' => '01712345678',
            'full_address' => 'Elsewhere',
        ]);
        $this->actingAs($user);

        Livewire::test(Addresses::class)
            ->call('create')
            ->set('address.phone', 'not-a-phone')
            ->call('save')
            ->assertHasErrors(['address.name', 'address.phone', 'address.full_address'])
            ->assertSet('showForm', true);

        Livewire::test(Addresses::class)->call('delete', $foreign->id)->assertNotFound();
        $this->assertModelExists($foreign);
    }

    public function test_profile_can_be_updated(): void
    {
        $user = User::factory()->create(['email' => 'old@example.com']);
        User::factory()->create(['phone' => '01811111111']);
        $this->actingAs($user);

        Livewire::test(Settings::class)
            ->assertSet('email', 'old@example.com')
            ->set('phone', '01811111111')
            ->call('saveProfile')
            ->assertHasErrors('phone');

        Livewire::test(Settings::class)
            ->set('name', 'New Name')
            ->set('email', 'new@example.com')
            ->set('phone', '')
            ->call('saveProfile')
            ->assertHasNoErrors()
            ->assertDispatched('toast', type: 'success', message: 'Profile updated.');

        $user->refresh();
        $this->assertSame('New Name', $user->name);
        $this->assertSame('new@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
        $this->assertNull($user->phone);
    }

    public function test_password_change_requires_the_current_password(): void
    {
        $user = User::factory()->create(['password' => 'old-secret-pass']);
        $this->actingAs($user);

        Livewire::test(Settings::class)
            ->set('current_password', 'wrong-pass')
            ->set('password', 'new-secret-pass')
            ->set('password_confirmation', 'new-secret-pass')
            ->call('updatePassword')
            ->assertHasErrors(['current_password' => 'The current password is incorrect.']);

        Livewire::test(Settings::class)
            ->set('current_password', 'old-secret-pass')
            ->set('password', 'new-secret-pass')
            ->set('password_confirmation', 'new-secret-pass')
            ->call('updatePassword')
            ->assertHasNoErrors()
            ->assertSet('password', '')
            ->assertDispatched('toast', type: 'success', message: 'Password updated. Other devices have been logged out.');

        $this->assertTrue(Hash::check('new-secret-pass', $user->fresh()->password));
    }

    public function test_google_users_can_set_a_first_password(): void
    {
        $user = User::factory()->create(['password' => null, 'google_id' => 'g-1']);
        $this->actingAs($user);

        Livewire::test(Settings::class)
            ->assertSee('Set a password')
            ->assertDontSee('Current password')
            ->set('password', 'new-secret-pass')
            ->set('password_confirmation', 'new-secret-pass')
            ->call('updatePassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('new-secret-pass', $user->fresh()->password));
    }

    public function test_avatar_upload_stores_a_re_encoded_image(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(Settings::class)
            ->set('avatar', UploadedFile::fake()->image('me.png', 200, 200))
            ->assertDispatched('toast', type: 'success', message: 'Photo updated.');

        $this->assertStringContainsString('/avatars/', (string) $user->fresh()->avatar);
    }

    protected function createOrder(User $user, string $number): Order
    {
        return Order::query()->create([
            'user_id' => $user->id,
            'order_number' => $number,
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'customer_phone' => '01712345678',
            'shipping_address' => ['address' => 'House 1, Road 2', 'city' => 'Dhaka'],
            'shipping_method_title' => 'Inside Dhaka',
            'currency' => 'BDT',
            'subtotal' => 500,
            'shipping_cost' => 60,
            'discount' => 0,
            'total' => 560,
            'payment_method' => 'cod',
            'payment_status' => 'pending',
            'status' => OrderStatus::Pending,
        ]);
    }
}
