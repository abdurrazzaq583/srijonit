<?php

use App\Http\Controllers\Admin\AddonController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OrderTrackingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Storefront
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/menu', [MenuController::class, 'index'])->name('menu.index');
Route::get('/menu/{product}', [MenuController::class, 'show'])->name('menu.show');
Route::post('/menu/{product}/review', [MenuController::class, 'storeReview'])->name('menu.review');
Route::get('/offers', [HomeController::class, 'offers'])->name('offers');
Route::get('/about', [HomeController::class, 'about'])->name('about');
Route::get('/delivery-info', [HomeController::class, 'delivery'])->name('delivery');
Route::get('/contact', [HomeController::class, 'contact'])->name('contact');
Route::post('/contact', [HomeController::class, 'storeContact'])->name('contact.store');
Route::post('/newsletter', [HomeController::class, 'newsletter'])->name('newsletter.store');

Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/summary', [CartController::class, 'summary'])->name('cart.summary');
Route::post('/cart/coupon', [CartController::class, 'applyCoupon'])->name('cart.coupon');

Route::get('/track', [OrderTrackingController::class, 'show'])->name('track');
Route::post('/track', [OrderTrackingController::class, 'lookup'])->name('track.lookup');

/*
|--------------------------------------------------------------------------
| Auth
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/my-account', [AuthController::class, 'account'])->name('account.index');
    Route::get('/my-orders', [AuthController::class, 'orders'])->name('account.orders');
    Route::get('/my-orders/{order}', [AuthController::class, 'orderDetail'])->name('account.order');
    Route::post('/my-account/profile', [AuthController::class, 'updateProfile'])->name('account.profile');
    Route::post('/my-account/password', [AuthController::class, 'updatePassword'])->name('account.password');
});

/*
|--------------------------------------------------------------------------
| Checkout
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/order-success/{order}', [CheckoutController::class, 'success'])
        ->middleware('signed')
        ->name('order.success');
});

Route::post('/checkout/preview', [CheckoutController::class, 'preview'])->name('checkout.preview');

/*
|--------------------------------------------------------------------------
| Admin
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AdminAuthController::class, 'login'])->name('login.store');
    });

    Route::post('/logout', [AdminAuthController::class, 'logout'])->middleware('auth')->name('logout');

    Route::middleware(['auth', 'staff'])->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // Orders
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::get('/orders/{order}/print', [OrderController::class, 'print'])->name('orders.print');
        Route::post('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
        Route::post('/orders/{order}/quick-status', [OrderController::class, 'quickUpdate'])->name('orders.quick');
        Route::post('/orders/{order}/rider', [OrderController::class, 'assignRider'])->name('orders.rider');
        Route::post('/orders/{order}/payment', [OrderController::class, 'updatePayment'])->name('orders.payment');
        Route::delete('/orders/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');

        // Products
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::post('/products/{product}/toggle', [ProductController::class, 'toggle'])->name('products.toggle');
        Route::post('/products/{product}/availability', [ProductController::class, 'availability'])->name('products.availability');
        Route::post('/products/{product}/feature', [ProductController::class, 'feature'])->name('products.feature');
        Route::delete('/products/{product}/images/{imageId}', [ProductController::class, 'deleteImage'])->name('products.image.destroy');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

        // Categories
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::post('/categories/{category}/toggle', [CategoryController::class, 'toggle'])->name('categories.toggle');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        // Addons
        Route::get('/addons', [AddonController::class, 'index'])->name('addons.index');
        Route::post('/addons', [AddonController::class, 'store'])->name('addons.store');
        Route::put('/addons/{addon}', [AddonController::class, 'update'])->name('addons.update');
        Route::delete('/addons/{addon}', [AddonController::class, 'destroy'])->name('addons.destroy');

        // Banners
        Route::get('/banners', [SettingsController::class, 'banners'])->name('banners.index');
        Route::post('/banners', [SettingsController::class, 'storeBanner'])->name('banners.store');
        Route::put('/banners/{banner}', [SettingsController::class, 'updateBanner'])->name('banners.update');
        Route::delete('/banners/{banner}', [SettingsController::class, 'destroyBanner'])->name('banners.destroy');

        // Users & staff
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/toggle', [UserController::class, 'toggleActive'])->name('users.toggle');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        // Content
        Route::get('/reviews', [ContentController::class, 'reviews'])->name('reviews.index');
        Route::post('/reviews/{review}/toggle', [ContentController::class, 'toggleReview'])->name('reviews.toggle');
        Route::post('/reviews/{review}/feature', [ContentController::class, 'featureReview'])->name('reviews.feature');
        Route::delete('/reviews/{review}', [ContentController::class, 'destroyReview'])->name('reviews.destroy');

        Route::get('/messages', [ContentController::class, 'messages'])->name('messages.index');
        Route::post('/messages/{message}/toggle', [ContentController::class, 'readMessage'])->name('messages.toggle');
        Route::delete('/messages/{message}', [ContentController::class, 'destroyMessage'])->name('messages.destroy');

        Route::get('/coupons', [ContentController::class, 'coupons'])->name('coupons.index');
        Route::post('/coupons', [ContentController::class, 'storeCoupon'])->name('coupons.store');
        Route::put('/coupons/{coupon}', [ContentController::class, 'updateCoupon'])->name('coupons.update');
        Route::delete('/coupons/{coupon}', [ContentController::class, 'destroyCoupon'])->name('coupons.destroy');

        Route::get('/delivery-zones', [ContentController::class, 'zones'])->name('zones.index');
        Route::post('/delivery-zones', [ContentController::class, 'storeZone'])->name('zones.store');
        Route::put('/delivery-zones/{zone}', [ContentController::class, 'updateZone'])->name('zones.update');
        Route::delete('/delivery-zones/{zone}', [ContentController::class, 'destroyZone'])->name('zones.destroy');

        // Settings & profile
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::get('/profile', [AdminAuthController::class, 'profile'])->name('profile');
        Route::post('/profile', [AdminAuthController::class, 'updateProfile'])->name('profile.update');
        Route::post('/profile/password', [AdminAuthController::class, 'updatePassword'])->name('profile.password');
    });
});