<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\OwnerAccessController;
use App\Http\Controllers\OwnerCatalogController;
use App\Http\Controllers\OwnerChatController;
use App\Http\Controllers\OwnerOperationsController;
use App\Http\Controllers\OwnerSettingsController;
use App\Http\Controllers\PayfastController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\StoreChatController;
use App\Http\Controllers\StorefrontController;
use App\Http\Controllers\SupportController;
use App\Http\Middleware\StaffMfa;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('/store/chat', [StoreChatController::class, 'history'])->middleware('throttle:60,1')->block(25, 25)->name('store.chat.history');
Route::post('/store/chat', StoreChatController::class)->middleware('throttle:store-chat')->block(25, 25)->name('store.chat');
Route::post('/store/chat/new', [StoreChatController::class, 'newConversation'])->middleware('throttle:10,1')->block(25, 25)->name('store.chat.new');
Route::get('/shop', [StorefrontController::class, 'shop'])->name('shop');
Route::get('/shop/suggestions', [StorefrontController::class, 'suggestions'])->middleware('throttle:50,1')->name('suggestions');
Route::get('/shop/{product}', [StorefrontController::class, 'product'])->name('products.show');
Route::get('/services', [StorefrontController::class, 'services'])->name('services');
Route::get('/pages/{slug}', [StorefrontController::class, 'page'])->where('slug', '[a-z0-9-]+')->name('page');
Route::get('/sitemap.xml', [StorefrontController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', fn () => response("User-agent: *\nDisallow: /owner\nDisallow: /account\nDisallow: /checkout\nDisallow: /orders/\nDisallow: /booking/\nDisallow: /cart\nDisallow: /wishlist\nDisallow: /newsletter/\nSitemap: ".route('sitemap')."\n", 200, ['Content-Type' => 'text/plain']));

Route::get('/book-support', [SupportController::class, 'bookingForm'])->name('bookings.create');
Route::post('/book-support', [SupportController::class, 'book'])->middleware('throttle:6,10')->name('bookings.store');
Route::get('/booking/{token}', [SupportController::class, 'booking'])->whereUuid('token')->name('bookings.show');
Route::view('/contact', 'shop.contact')->name('contact');
Route::post('/contact', [SupportController::class, 'inquiry'])->middleware('throttle:6,10')->name('contact.send');
Route::post('/newsletter', [SupportController::class, 'subscribe'])->middleware('throttle:6,10')->name('newsletter.subscribe');
Route::match(['get', 'post'], '/newsletter/{token}/unsubscribe', [SupportController::class, 'unsubscribe'])->whereUuid('token')
    ->middleware('throttle:12,1')->name('newsletter.unsubscribe');

Route::get('/wishlist', [AccountController::class, 'wishlist'])->name('wishlist');
Route::post('/wishlist/{product}', [AccountController::class, 'toggle'])->block(10, 10)->name('wishlist.toggle');
Route::get('/cart', [CheckoutController::class, 'cart'])->name('cart');
Route::post('/cart/product/{product}', [CheckoutController::class, 'add'])->block(10, 10)->name('cart.add');
Route::patch('/cart/{key}', [CheckoutController::class, 'update'])->where('key', '\d+:\d+')->block(10, 10)->name('cart.update');
Route::get('/checkout', [CheckoutController::class, 'show'])->block(10, 10)->name('checkout');
Route::post('/checkout/review', [CheckoutController::class, 'review'])->block(10, 10)->name('checkout.review');
Route::post('/checkout', [CheckoutController::class, 'place'])->middleware('throttle:12,1')->block(10, 10)->name('checkout.place');
Route::get('/orders/{token}', [CheckoutController::class, 'receipt'])->whereUuid('token')->name('orders.show');
Route::get('/orders/{token}/pay', [CheckoutController::class, 'pay'])->whereUuid('token')->name('orders.pay');
Route::get('/orders/{token}/invoice', [CheckoutController::class, 'invoice'])->whereUuid('token')->name('orders.invoice');
Route::post('/orders/{token}/return', [AccountController::class, 'returnOrder'])->whereUuid('token')
    ->middleware('throttle:6,10')->name('orders.return');
Route::post('/payments/payfast/notify', PayfastController::class)->middleware('throttle:180,1')->name('payfast.notify');

Route::middleware('auth')->group(function () {
    Route::get('/account', [AccountController::class, 'show'])->name('account');
    Route::patch('/account/profile', [AccountController::class, 'profile'])->middleware('throttle:10,1')->name('account.profile');
    Route::post('/account/addresses', [AccountController::class, 'address'])->name('account.addresses.store');
    Route::patch('/account/addresses/{address}', [AccountController::class, 'address'])->name('account.addresses.update');
    Route::delete('/account/addresses/{address}', [AccountController::class, 'deleteAddress'])->name('account.addresses.delete');
    Route::post('/account/deletion', [AccountController::class, 'deletion'])->middleware('throttle:3,10')->name('account.deletion');
    Route::get('/account/security', [SecurityController::class, 'show'])->name('account.security');
    Route::post('/account/security/{action}', [SecurityController::class, 'change'])->whereIn('action', ['enable', 'confirm', 'disable', 'recovery'])
        ->middleware('throttle:8,1')->name('account.security.change');
    Route::post('/shop/{product}/reviews', [AccountController::class, 'review'])->middleware(['verified', 'throttle:5,1'])->name('reviews.store');
});

Route::get('/owner/login', [OwnerAccessController::class, 'login'])->name('owner.login');
Route::post('/owner/login', [OwnerAccessController::class, 'authenticate'])->middleware(['guest', 'throttle:login'])->name('owner.login.store');
Route::get('/owner/setup', [OwnerAccessController::class, 'setup'])->middleware('guest')->name('owner.setup');
Route::post('/owner/setup', [OwnerAccessController::class, 'create'])->middleware(['guest', 'throttle:5,1'])->name('owner.setup.store');

Route::prefix('owner')->name('owner.')->middleware(['auth', 'verified', StaffMfa::class])->group(function () {
    Route::get('/', [OwnerOperationsController::class, 'dashboard'])->can('dashboard')->name('dashboard');
    Route::get('/reports/orders.csv', [OwnerOperationsController::class, 'export'])->can('reports')->name('reports.export');
    Route::get('/inventory', [OwnerCatalogController::class, 'inventory'])->can('inventory')->name('inventory');
    Route::post('/inventory/{product:id}', [OwnerCatalogController::class, 'adjust'])->can('inventory')->name('inventory.adjust');
    Route::get('/products', [OwnerCatalogController::class, 'index'])->can('products')->name('products');
    Route::get('/products/create', [OwnerCatalogController::class, 'edit'])->can('products')->name('products.create');
    Route::post('/products', [OwnerCatalogController::class, 'save'])->can('products')->name('products.store');
    Route::get('/products/{product:id}', [OwnerCatalogController::class, 'edit'])->can('products')->name('products.edit');
    Route::patch('/products/{product:id}', [OwnerCatalogController::class, 'save'])->can('products')->name('products.update');
    Route::patch('/products/{product:id}/images/{image}/cover', [OwnerCatalogController::class, 'coverImage'])->can('products')->name('products.images.cover');
    Route::delete('/products/{product:id}/images/{image}', [OwnerCatalogController::class, 'deleteImage'])->can('products')->name('products.images.delete');
    Route::post('/products/{product:id}/variants', [OwnerCatalogController::class, 'variant'])->can('products')->name('products.variants.store');
    Route::patch('/products/{product:id}/variants/{variant}', [OwnerCatalogController::class, 'variant'])->can('products')->name('products.variants.update');
    Route::get('/orders', [OwnerOperationsController::class, 'orders'])->can('orders')->name('orders');
    Route::get('/orders/{order}', [OwnerOperationsController::class, 'editOrder'])->can('orders')->name('orders.edit');
    Route::patch('/orders/{order}', [OwnerOperationsController::class, 'saveOrder'])->can('orders')->name('orders.update');
    Route::post('/orders/{order}/payment', [OwnerOperationsController::class, 'payment'])->can('payments')->name('orders.payment');
    Route::post('/orders/{order}/refund', [OwnerOperationsController::class, 'refund'])->can('payments')->name('orders.refund');
    Route::patch('/orders/{order}/returns/{returnRequest}', [OwnerOperationsController::class, 'returnRequest'])->can('orders')->name('orders.returns');
    Route::get('/bookings', [OwnerOperationsController::class, 'bookings'])->can('bookings')->name('bookings');
    Route::get('/bookings/{booking}', [OwnerOperationsController::class, 'editBooking'])->can('bookings')->name('bookings.edit');
    Route::patch('/bookings/{booking}', [OwnerOperationsController::class, 'saveBooking'])->can('bookings')->name('bookings.update');
    Route::get('/bookings/{booking}/photo', [OwnerOperationsController::class, 'photo'])->can('bookings')->name('bookings.photo');
    Route::get('/chats', [OwnerChatController::class, 'index'])->can('messages')->name('chats');
    Route::get('/chats/{conversation}', [OwnerChatController::class, 'show'])->whereNumber('conversation')->can('messages')->name('chats.show');
    Route::patch('/chats/{conversation}/review', [OwnerChatController::class, 'review'])->whereNumber('conversation')->can('messages')->name('chats.review');
    Route::get('/messages', [OwnerOperationsController::class, 'messages'])->can('messages')->name('messages');
    Route::get('/messages/{inquiry}', [OwnerOperationsController::class, 'editMessage'])->can('messages')->name('messages.edit');
    Route::patch('/messages/{inquiry}', [OwnerOperationsController::class, 'saveMessage'])->can('messages')->name('messages.update');
    Route::get('/customers', [OwnerSettingsController::class, 'customers'])->can('customers')->name('customers');
    Route::get('/reviews', [OwnerSettingsController::class, 'reviews'])->can('content')->name('reviews');
    Route::patch('/reviews/{review}', [OwnerSettingsController::class, 'review'])->can('content')->name('reviews.update');
    Route::get('/subscribers', [OwnerSettingsController::class, 'subscribers'])->can('promotions')->name('subscribers');
    Route::get('/audit', [OwnerSettingsController::class, 'audit'])->can('audit')->name('audit');
    Route::get('/settings', [OwnerSettingsController::class, 'settings'])->can('settings')->name('settings');
    Route::patch('/settings', [OwnerSettingsController::class, 'saveSettings'])->can('settings')->name('settings.update');
    Route::get('/users', [OwnerSettingsController::class, 'users'])->can('users')->name('users');
    Route::patch('/users/{user}', [OwnerSettingsController::class, 'user'])->can('users')->name('users.update');
    Route::get('/content/{resource}', [OwnerSettingsController::class, 'resource'])->name('resource');
    Route::get('/content/{resource}/{id}', [OwnerSettingsController::class, 'resourceEdit'])->whereNumber('id')->name('resource.edit');
    Route::post('/content/{resource}/{id?}', [OwnerSettingsController::class, 'resourceSave'])->whereNumber('id')->name('resource.save');
});

Route::fallback(fn () => response()->view('errors.404', [], 404));
