<?php

use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\SocialAuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SeoController;
use App\Livewire\Pages;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| Storefront (Livewire pages, server-rendered for SEO, SPA navigation via wire:navigate)
|--------------------------------------------------------------------------
*/

Route::livewire('/', Pages\Home::class)->name('home');

Route::livewire('/shop', Pages\Shop::class)->name('shop');
Route::livewire('/categories', Pages\Categories::class)->name('categories');
Route::livewire('/offers', Pages\Offers::class)->name('offers');

// Old static-export URL: /product/?slug=...
Route::get('/product', fn (Request $request) => $request->filled('slug')
    ? redirect()->route('product.show', array_filter(['slug' => $request->query('slug'), 'review' => $request->query('review')]), 301)
    : redirect()->route('shop', status: 301));
Route::livewire('/product/{slug}', Pages\ProductShow::class)->name('product.show');

Route::livewire('/cart', Pages\Cart::class)->name('cart');
Route::livewire('/checkout', Pages\Checkout::class)->name('checkout');
Route::livewire('/order-success', Pages\OrderSuccess::class)->name('order-success');
Route::livewire('/track-order', Pages\TrackOrder::class)->name('track-order');

Route::get('/blog/post', fn (Request $request) => $request->filled('slug')
    ? redirect()->route('blog.show', ['slug' => $request->query('slug')], 301)
    : redirect()->route('blog', status: 301));
Route::livewire('/blog', Pages\Blog\Index::class)->name('blog');
Route::livewire('/blog/category/{slug}', Pages\Blog\Category::class)->name('blog.category');
Route::livewire('/blog/{slug}', Pages\Blog\Show::class)->name('blog.show');

Route::livewire('/about', Pages\About::class)->name('about');
Route::livewire('/contact', Pages\Contact::class)->name('contact');
Route::livewire('/privacy-policy', Pages\PrivacyPolicy::class)->name('privacy');
Route::livewire('/terms', Pages\Terms::class)->name('terms');

/*
|--------------------------------------------------------------------------
| Customer authentication and account
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::livewire('/login', Pages\Auth\Login::class)->name('login');
    Route::livewire('/register', Pages\Auth\Register::class)->name('register');
    Route::livewire('/forgot-password', Pages\Auth\ForgotPassword::class)->name('password.request');
});
// Reachable while signed in too: the link in the email works even if another account is open.
Route::livewire('/reset-password', Pages\Auth\ResetPassword::class)->name('password.reset');

Route::middleware(['guest', 'throttle:auth'])->group(function () {
    Route::get('/auth/{provider}/redirect', [SocialAuthController::class, 'redirect'])
        ->whereIn('provider', AuthService::SOCIAL_PROVIDERS)
        ->name('auth.social.redirect');
    Route::get('/auth/{provider}/callback', [SocialAuthController::class, 'callback'])
        ->whereIn('provider', AuthService::SOCIAL_PROVIDERS)
        ->name('auth.social.callback');
});
Route::post('/logout', LogoutController::class)->name('logout');

Route::middleware(['auth', 'active'])->prefix('account')->group(function () {
    Route::livewire('/', Pages\Account\Overview::class)->name('account');
    Route::livewire('/orders', Pages\Account\Orders::class)->name('account.orders');
    // Old static-export URL: /account/orders/details/?number=...
    Route::get('/orders/details', fn (Request $request) => redirect()->route('account.orders.show', ['orderNumber' => (string) $request->query('number')], 301));
    Route::livewire('/orders/{orderNumber}', Pages\Account\OrderDetail::class)->name('account.orders.show');
    Route::livewire('/addresses', Pages\Account\Addresses::class)->name('account.addresses');
    Route::livewire('/settings', Pages\Account\Settings::class)->name('account.settings');
});

/*
|--------------------------------------------------------------------------
| Staff dashboard (React single-page app; data comes from /api/v1)
|--------------------------------------------------------------------------
*/

Route::get('/dashboard/{path?}', DashboardController::class)->where('path', '.*')->name('dashboard');

/*
|--------------------------------------------------------------------------
| SEO files, health checks and storage
|--------------------------------------------------------------------------
*/

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/manifest.webmanifest', [SeoController::class, 'manifest'])->name('manifest');

// Unlike /up, this also checks the database, so it fails when DB credentials or grants are wrong.
Route::get('/api-health', function () {
    try {
        DB::select('select 1');
        $database = 'ok';
    } catch (Throwable) {
        $database = 'unreachable';
    }

    return response()->json([
        'status' => $database === 'ok' ? 'ok' : 'error',
        'database' => $database,
        'php' => PHP_VERSION,
        'storage_link' => is_dir(public_path('storage')),
        'time' => now()->toIso8601String(),
    ], $database === 'ok' ? 200 : 503)->header('Cache-Control', 'no-store');
})->name('api-health');

// Apache serves these through the public/storage symlink; requests only reach Laravel when
// the symlink is missing or broken (shared hosts often block or break symlinks).
Route::get('/storage/{path}', function (string $path) {
    $disk = Storage::disk('public');
    abort_if(preg_match('#(^|/)\.#', $path) === 1 || ! $disk->fileExists($path), response('Not Found', 404, ['Content-Type' => 'text/plain']));

    return response()->file($disk->path($path), ['Cache-Control' => 'public, max-age=31536000, immutable']);
})->where('path', '.*')->name('storage.fallback');

// Unknown URLs render errors/404 inside the web middleware, so the header sees the session
// (cart, signed-in customer). Unknown /api/* paths still get a JSON 404 (see bootstrap/app.php).
Route::fallback(fn (Request $request) => abort(404, "The route {$request->path()} could not be found."));
