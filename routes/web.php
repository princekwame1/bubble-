<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ReferralController as AdminReferralController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SmsController;
use App\Http\Controllers\Admin\ZoneController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\ShopController;
use Illuminate\Support\Facades\Route;

// SEO
Route::get('/robots.txt', function () {
    $lines = ['User-agent: *', 'Disallow: /cart', 'Disallow: /checkout', 'Disallow: /track/', 'Disallow: /dashboard', 'Disallow: /login', 'Disallow: /earn', '', 'Sitemap: '.url('/sitemap.xml')];

    return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain']);
});
Route::get('/sitemap.xml', function () {
    $urls = collect([['loc' => url('/'), 'lastmod' => now(), 'priority' => '1.0']])
        ->merge(\App\Models\Product::where('is_active', true)->get()->map(fn ($p) => [
            'loc' => route('product', $p), 'lastmod' => $p->updated_at ?? now(), 'priority' => '0.8',
        ]));
    $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
    foreach ($urls as $u) {
        $xml .= '  <url><loc>'.e($u['loc']).'</loc><lastmod>'.$u['lastmod']->toAtomString().'</lastmod><priority>'.$u['priority'].'</priority></url>'."\n";
    }

    return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml']);
});

// Shop
Route::get('/', [ShopController::class, 'home'])->name('home');
Route::get('/p/{product}', [ShopController::class, 'show'])->name('product');
Route::get('/cart', [ShopController::class, 'cart'])->name('cart');
Route::post('/cart/{product}', [ShopController::class, 'add'])->name('cart.add');
Route::patch('/cart/{product}', [ShopController::class, 'update'])->name('cart.update');
Route::delete('/cart/{product}', [ShopController::class, 'remove'])->name('cart.remove');
Route::get('/checkout', [ShopController::class, 'checkout'])->name('checkout');
Route::post('/checkout', [ShopController::class, 'placeOrder'])->name('checkout.place');
Route::get('/track', [ShopController::class, 'trackForm'])->name('track.form');
Route::get('/track/{order}', [ShopController::class, 'track'])->name('track');

// Refer & Earn (phone + password; an SMS code verifies the phone when setting a password)
Route::get('/refer', [ReferralController::class, 'show'])->name('refer');
Route::post('/refer/login', [ReferralController::class, 'login'])->name('refer.login')->middleware('throttle:10,1');
Route::post('/refer', [ReferralController::class, 'register'])->name('refer.register')->middleware('throttle:5,1');
Route::post('/refer/forgot', [ReferralController::class, 'forgot'])->name('refer.forgot')->middleware('throttle:5,1');
Route::post('/refer/verify', [ReferralController::class, 'verify'])->name('refer.verify')->middleware('throttle:10,1');
Route::post('/refer/resend', [ReferralController::class, 'resend'])->name('refer.resend')->middleware('throttle:3,1');
Route::get('/earn', [ReferralController::class, 'dashboard'])->name('earn');
Route::post('/earn/withdraw', [ReferralController::class, 'withdraw'])->name('earn.withdraw')->middleware('throttle:5,1');
Route::post('/earn/profile', [ReferralController::class, 'updateProfile'])->name('earn.profile')->middleware('throttle:10,1');
Route::post('/earn/password', [ReferralController::class, 'changePassword'])->name('earn.password')->middleware('throttle:5,1');
Route::post('/earn/logout', [ReferralController::class, 'logout'])->name('earn.logout');

// Paystack (Mobile Money)
Route::post('/track/{order}/pay', [PaymentController::class, 'pay'])->name('payment.pay')->middleware('throttle:10,1');
Route::get('/payment/callback', [PaymentController::class, 'callback'])->name('payment.callback');
Route::post('/paystack/webhook', [PaymentController::class, 'webhook'])->name('payment.webhook');

// Auth
Route::get('/login', [AuthController::class, 'show'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Dashboard
Route::middleware('auth')->prefix('dashboard')->name('dashboard')->group(function () {
    Route::get('/', DashboardController::class);
    Route::get('/orders', [OrderController::class, 'index'])->name('.orders');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('.orders.show');
    Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('.orders.status');

    Route::get('/sms', [SmsController::class, 'index'])->name('.sms');
    Route::post('/sms/{sms}/resend', [SmsController::class, 'resend'])->name('.sms.resend')->middleware('throttle:20,1');

    Route::get('/products', [ProductController::class, 'index'])->name('.products');
    Route::get('/products/create', [ProductController::class, 'create'])->name('.products.create');
    Route::post('/products', [ProductController::class, 'store'])->name('.products.store');
    Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('.products.edit');
    Route::put('/products/{product}', [ProductController::class, 'update'])->name('.products.update');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('.products.destroy');

    Route::get('/zones', [ZoneController::class, 'index'])->name('.zones');
    Route::post('/zones', [ZoneController::class, 'store'])->name('.zones.store');
    Route::put('/zones/{zone}', [ZoneController::class, 'update'])->name('.zones.update');
    Route::delete('/zones/{zone}', [ZoneController::class, 'destroy'])->name('.zones.destroy');

    Route::get('/referrals', [AdminReferralController::class, 'index'])->name('.referrals');
    Route::put('/referrals/settings', [AdminReferralController::class, 'updateSettings'])->name('.referrals.settings');
    Route::patch('/referrals/withdrawals/{withdrawal}', [AdminReferralController::class, 'processWithdrawal'])->name('.referrals.withdrawals');
    Route::post('/referrals/{referrer}/password', [AdminReferralController::class, 'resetPassword'])->name('.referrals.password');

    Route::get('/settings', [SettingsController::class, 'edit'])->name('.settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('.settings.update');
    Route::delete('/settings/paystack-secret', [SettingsController::class, 'clearSecret'])->name('.settings.clear-secret');
});
