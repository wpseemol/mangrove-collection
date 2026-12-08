<?php

namespace Tests\Feature\Storefront;

use App\Livewire\Pages\Auth\ForgotPassword;
use App\Livewire\Pages\Auth\Login;
use App\Livewire\Pages\Auth\Register;
use App\Livewire\Pages\Auth\ResetPassword;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as SocialiteUser;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class AuthPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_pages_render_and_are_noindex(): void
    {
        foreach (['/login' => 'Welcome back', '/register' => 'Create your account', '/forgot-password' => 'Forgot your password?', '/reset-password?token=abc&email=a@example.com' => 'Choose a new password'] as $url => $text) {
            $this->get($url)
                ->assertOk()
                ->assertSee($text)
                ->assertSee('<meta name="robots" content="noindex, follow">', false);
        }
    }

    public function test_signed_in_users_are_sent_from_login_to_their_account(): void
    {
        $this->actingAs(User::factory()->create())->get('/login')->assertRedirect(route('account'));
    }

    public function test_customer_logs_in_with_email_and_lands_on_the_intended_page(): void
    {
        $user = User::factory()->create(['email' => 'karim@example.com', 'password' => 'secret-pass']);
        session()->put('url.intended', url('/account/orders'));

        Livewire::test(Login::class)
            ->set('login', 'karim@example.com')
            ->set('password', 'secret-pass')
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertRedirect('/account/orders');

        $this->assertAuthenticatedAs($user, 'web');
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_customer_logs_in_with_phone_and_follows_a_safe_redirect_param(): void
    {
        $user = User::factory()->create(['phone' => '01811111111', 'password' => 'secret-pass']);

        Livewire::withQueryParams(['redirect' => '/checkout'])
            ->test(Login::class)
            ->set('login', '01811111111')
            ->set('password', 'secret-pass')
            ->call('authenticate')
            ->assertRedirect('/checkout');

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_off_site_redirect_params_are_ignored(): void
    {
        User::factory()->create(['email' => 'a@example.com', 'password' => 'secret-pass']);

        Livewire::withQueryParams(['redirect' => '//evil.example'])
            ->test(Login::class)
            ->set('login', 'a@example.com')
            ->set('password', 'secret-pass')
            ->call('authenticate')
            ->assertRedirect(route('account'));
    }

    public function test_wrong_password_and_deactivated_accounts_are_refused(): void
    {
        User::factory()->create(['email' => 'a@example.com', 'password' => 'secret-pass']);
        User::factory()->create(['email' => 'off@example.com', 'password' => 'secret-pass', 'is_active' => false]);

        Livewire::test(Login::class)
            ->set('login', 'a@example.com')
            ->set('password', 'wrong')
            ->call('authenticate')
            ->assertHasErrors('login')
            ->assertNoRedirect();

        Livewire::test(Login::class)
            ->set('login', 'off@example.com')
            ->set('password', 'secret-pass')
            ->call('authenticate')
            ->assertHasErrors(['login' => 'Your account has been deactivated.']);

        $this->assertGuest('web');
    }

    public function test_login_is_rate_limited(): void
    {
        User::factory()->create(['email' => 'a@example.com', 'password' => 'secret-pass']);

        $component = Livewire::test(Login::class)->set('login', 'a@example.com')->set('password', 'wrong');

        foreach (range(1, 5) as $attempt) {
            $component->call('authenticate');
        }

        $component->set('password', 'secret-pass')->call('authenticate');

        $this->assertStringContainsString('Too many login attempts', $component->errors()->first('login'));
        $this->assertGuest('web');
    }

    public function test_staff_are_sent_to_the_dashboard(): void
    {
        User::factory()->admin()->create(['email' => 'admin@example.com', 'password' => 'secret-pass']);

        Livewire::test(Login::class)
            ->set('login', 'admin@example.com')
            ->set('password', 'secret-pass')
            ->call('authenticate')
            ->assertRedirect(route('dashboard'));
    }

    public function test_customers_visiting_the_dashboard_are_sent_to_their_account(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get('/dashboard')
            ->assertRedirect(route('account'));

        $this->actingAs($customer)
            ->get('/dashboard/orders')
            ->assertRedirect(route('account'));
    }

    public function test_staff_can_open_the_dashboard_shell(): void
    {
        $this->actingAs(User::factory()->manager()->create())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Dashboard |', false);
    }

    public function test_password_login_switch_hides_the_form_but_keeps_staff_access(): void
    {
        app(SettingsService::class)->update(['password_login_enabled' => false]);
        User::factory()->create(['email' => 'c@example.com', 'password' => 'secret-pass']);
        User::factory()->manager()->create(['email' => 'm@example.com', 'password' => 'secret-pass']);

        $this->get('/login')->assertOk()->assertSee('Sign-in is unavailable right now')->assertDontSee('Keep me signed in');

        Livewire::test(Login::class)
            ->set('login', 'c@example.com')
            ->set('password', 'secret-pass')
            ->call('authenticate')
            ->assertHasErrors('login');

        Livewire::test(Login::class)
            ->set('login', 'm@example.com')
            ->set('password', 'secret-pass')
            ->call('authenticate')
            ->assertRedirect(route('dashboard'));
    }

    public function test_customer_can_register(): void
    {
        Livewire::test(Register::class)
            ->set('name', 'Rahim')
            ->set('email', 'rahim@example.com')
            ->set('phone', '')
            ->set('password', 'secret-pass')
            ->set('password_confirmation', 'secret-pass')
            ->call('register')
            ->assertHasNoErrors()
            ->assertRedirect(route('account'));

        $user = User::query()->where('email', 'rahim@example.com')->firstOrFail();
        $this->assertSame('customer', $user->role->value);
        $this->assertNull($user->phone);
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_register_validates_like_the_api(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        Livewire::test(Register::class)
            ->set('name', 'Rahim')
            ->set('email', 'taken@example.com')
            ->set('password', 'short')
            ->set('password_confirmation', 'other')
            ->call('register')
            ->assertHasErrors(['email', 'password']);

        app(SettingsService::class)->update(['password_login_enabled' => false]);

        Livewire::test(Register::class)
            ->set('name', 'Rahim')
            ->set('email', 'new@example.com')
            ->set('password', 'secret-pass')
            ->set('password_confirmation', 'secret-pass')
            ->call('register')
            ->assertHasErrors('form');

        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
    }

    public function test_forgot_password_sends_a_link_without_revealing_accounts(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'r@example.com']);

        Livewire::test(ForgotPassword::class)
            ->set('email', 'r@example.com')
            ->call('sendLink')
            ->assertSet('status', 'If an account exists for that email, a password reset link has been sent.')
            ->assertSee('If an account exists for that email');

        Livewire::test(ForgotPassword::class)
            ->set('email', 'nobody@example.com')
            ->call('sendLink')
            ->assertSet('status', 'If an account exists for that email, a password reset link has been sent.');

        Notification::assertSentTo($user, ResetPasswordNotification::class);
        Notification::assertCount(1);
    }

    public function test_reset_password_sets_the_new_password(): void
    {
        $user = User::factory()->create(['email' => 'r@example.com']);
        $token = Password::broker()->createToken($user);

        Livewire::withQueryParams(['token' => $token, 'email' => 'r@example.com'])
            ->test(ResetPassword::class)
            ->assertSet('email', 'r@example.com')
            ->set('password', 'new-secret-pass')
            ->set('password_confirmation', 'new-secret-pass')
            ->call('resetPassword')
            ->assertHasNoErrors()
            ->assertSet('done', true)
            ->assertSee('Your password has been reset.');

        $this->assertTrue(Hash::check('new-secret-pass', $user->fresh()->password));
    }

    public function test_reset_password_rejects_a_bad_token_and_flags_missing_ones(): void
    {
        User::factory()->create(['email' => 'r@example.com']);

        Livewire::withQueryParams(['token' => 'wrongtoken', 'email' => 'r@example.com'])
            ->test(ResetPassword::class)
            ->set('password', 'new-secret-pass')
            ->set('password_confirmation', 'new-secret-pass')
            ->call('resetPassword')
            ->assertHasErrors('email')
            ->assertSet('done', false);

        $this->get('/reset-password')->assertOk()->assertSee('This reset link is invalid.');
    }

    public function test_logout_ends_the_session(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/logout')->assertRedirect(route('home'));

        $this->assertGuest('web');
    }

    public function test_google_redirect_and_callback_sign_the_customer_in(): void
    {
        $this->configureGoogle();
        $this->get('/login')->assertSee('Continue with Google');

        $provider = $this->mockGoogleProvider();
        $provider->shouldReceive('redirect')->andReturn(redirect('https://accounts.google.com/o/oauth2/auth?client_id=client-123'));
        $provider->shouldReceive('user')->andReturn($this->googleUser('g-1', 'new@gmail.com'));

        $this->get('/auth/google/redirect?redirect=/checkout')
            ->assertRedirect('https://accounts.google.com/o/oauth2/auth?client_id=client-123');

        $this->get('/auth/google/callback?code=abc&state=xyz')->assertRedirect(url('/checkout'));

        $user = User::query()->where('email', 'new@gmail.com')->firstOrFail();
        $this->assertSame('g-1', $user->google_id);
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_google_callback_links_an_existing_account_and_reports_failures(): void
    {
        $this->configureGoogle();
        $existing = User::factory()->create(['email' => 'old@gmail.com']);

        $provider = $this->mockGoogleProvider();
        $provider->shouldReceive('user')->once()->andReturn($this->googleUser('g-2', 'old@gmail.com'));

        $this->get('/auth/google/callback?code=abc')->assertRedirect(route('account'));
        $this->assertSame('g-2', $existing->fresh()->google_id);

        auth()->guard('web')->logout();
        $provider->shouldReceive('user')->andThrow(new \RuntimeException('Invalid state'));

        $this->get('/auth/google/callback?code=abc')
            ->assertRedirect(route('login'))
            ->assertSessionHas('auth_error', 'Unable to authenticate with Google.');
    }

    public function test_google_routes_bounce_back_when_google_is_not_configured(): void
    {
        $this->get('/login')->assertDontSee('Continue with Google');

        $this->get('/auth/google/redirect')
            ->assertRedirect(route('login'))
            ->assertSessionHas('auth_error', 'Google login is not configured.');
    }

    public function test_facebook_and_twitter_buttons_appear_when_configured(): void
    {
        app(SettingsService::class)->update([
            'facebook_login_enabled' => true,
            'facebook_client_id' => 'fb-app-id',
            'facebook_client_secret' => 'fb-secret',
            'twitter_login_enabled' => true,
            'twitter_client_id' => 'tw-client-id',
            'twitter_client_secret' => 'tw-secret',
        ]);

        $this->get('/login')
            ->assertSee('Continue with Facebook')
            ->assertSee('Continue with X')
            ->assertDontSee('Continue with Google');
    }

    public function test_facebook_callback_creates_a_customer(): void
    {
        app(SettingsService::class)->update([
            'facebook_login_enabled' => true,
            'facebook_client_id' => 'fb-app-id',
            'facebook_client_secret' => 'fb-secret',
        ]);

        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('redirectUrl')->with(route('auth.social.callback', 'facebook'))->andReturnSelf();
        $provider->shouldReceive('scopes')->with(['email', 'public_profile'])->andReturnSelf();
        $provider->shouldReceive('user')->andReturn(
            (new SocialiteUser)->map([
                'id' => 'fb-9',
                'name' => 'Fb User',
                'email' => 'fb@example.com',
                'avatar' => null,
            ])
        );

        Socialite::shouldReceive('driver')->with('facebook')->andReturn($provider);

        $this->get('/auth/facebook/callback?code=abc')->assertRedirect(route('account'));

        $this->assertDatabaseHas('users', ['email' => 'fb@example.com', 'facebook_id' => 'fb-9']);
        $this->assertAuthenticated('web');
    }

    public function test_google_stays_inactive_without_client_secret(): void
    {
        app(SettingsService::class)->update([
            'google_login_enabled' => true,
            'google_client_id' => 'client-123',
        ]);

        $this->get('/login')->assertDontSee('Continue with Google');
        $this->get('/auth/google/redirect')
            ->assertRedirect(route('login'))
            ->assertSessionHas('auth_error', 'Google login is not configured.');
    }

    protected function configureGoogle(): void
    {
        app(SettingsService::class)->update([
            'google_login_enabled' => true,
            'google_client_id' => 'client-123',
            'google_client_secret' => 'secret-xyz',
        ]);
    }

    protected function mockGoogleProvider(): GoogleProvider&Mockery\MockInterface
    {
        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('redirectUrl')->with(route('auth.social.callback', 'google'))->andReturnSelf();

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        return $provider;
    }

    protected function googleUser(string $id, string $email): SocialiteUser
    {
        return (new SocialiteUser)->setRaw(['email_verified' => true])->map([
            'id' => $id,
            'name' => 'Google User',
            'email' => $email,
            'avatar' => 'https://lh3.googleusercontent.com/a.png',
        ]);
    }
}
