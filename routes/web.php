<?php

use App\Http\Controllers\Admin\PackingSlipController;
use App\Http\Controllers\Admin\ReceiptController;
use App\Http\Controllers\HesabPayWebhookController;
use App\Http\Controllers\Storefront\AccountController;
use App\Http\Controllers\Storefront\AddressController;
use App\Http\Controllers\Storefront\CartController;
use App\Http\Controllers\Storefront\CategoryController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\CustomerAuthController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\NotificationController;
use App\Http\Controllers\Storefront\OnlinePaymentController;
use App\Http\Controllers\Storefront\OrderController;
use App\Http\Controllers\Storefront\PageController;
use App\Http\Controllers\Storefront\ProductController;
use App\Http\Controllers\Storefront\SearchController;
use App\Http\Controllers\Storefront\SearchSuggestController;
use App\Http\Controllers\Storefront\SellerController;
use App\Http\Controllers\Storefront\SellerOnboardingController;
use App\Http\Controllers\Storefront\SeoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| آدرس‌های صفحه‌های مشتری (فروشگاه)
|--------------------------------------------------------------------------
| پنل مدیریت در /admin است و آدرس‌هایش را Filament خودش می‌سازد.
*/

Route::get('/', HomeController::class)->name('home');

// گوگل: نقشه‌ی سایت و robots.txt (مرحله‌ی ۹-۱؛ فایل ثابت public/robots.txt برداشته شد)
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

// رسید چاپی پول گرفته‌شده (فقط کاربر پنل؛ اجازه در PaymentPolicy)
Route::get('/admin/receipts/{payment}', [ReceiptController::class, 'show'])
    ->middleware('auth')
    ->whereUuid('payment')
    ->name('admin.receipt');

// رسید چاپی تسویه با فروشنده (مرحله‌ی ۴؛ فقط صاحب و مدیر — SellerSettlementPolicy@view)
Route::get('/admin/settlement-receipts/{settlement}', [ReceiptController::class, 'settlement'])
    ->middleware('auth')
    ->whereUuid('settlement')
    ->name('admin.settlement-receipt');

// برگه‌ی بسته‌بندی برای چاپ (۶ قوس ۱۴۰۵؛ اجازه مثل دیدن سفارش — OrderPolicy@view)
Route::get('/admin/packing-slips/{order}', [PackingSlipController::class, 'show'])
    ->middleware('auth')
    ->whereUuid('order')
    ->name('admin.packing-slip');

Route::get('/page/{slug}', [PageController::class, 'show'])
    ->where('slug', '[^/]+')
    ->name('page.show');

// جنس و جستجو (آدرس جنس ممکن است حرف فارسی داشته باشد)
Route::get('/p/{slug}', [ProductController::class, 'show'])
    ->where('slug', '[^/]+')
    ->name('product.show');
Route::get('/search', SearchController::class)->middleware('throttle:storefront-search')->name('search');

// تکه‌های سبک برای جاوااسکریپت (۱۰ قوس ۱۴۰۵، الگو: علی‌بابا): نگاه سریع، کارت‌های علاقه‌مندی/بازدید اخیر،
// پیشنهاد جستجو. فقط خواندنی؛ همان قاعده‌ی دیده شدن لیست‌ها.
Route::middleware('throttle:storefront-browse')->group(function () {
    Route::get('/quick/{slug}', [ProductController::class, 'quick'])->where('slug', '[^/]+')->name('product.quick');
    Route::get('/products/cards', [ProductController::class, 'cards'])->name('products.cards');
    Route::get('/search/suggest', SearchSuggestController::class)->name('search.suggest');
});

// علاقه‌مندی‌ها: در همین دستگاه ذخیره می‌شود (بی حساب و بی جدول تازه)؛ صفحه کارت‌ها را با جاوااسکریپت می‌گیرد
Route::view('/wishlist', 'storefront.wishlist')->name('wishlist');

// سبد خرید (مهمان هم می‌تواند؛ سبد با کوکی)
Route::get('/cart', [CartController::class, 'show'])->name('cart.show');
Route::middleware('throttle:storefront-cart')->group(function () {
    Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
    Route::patch('/cart/items/{item}', [CartController::class, 'update'])->whereNumber('item')->name('cart.update');
    Route::delete('/cart/items/{item}', [CartController::class, 'remove'])->whereNumber('item')->name('cart.remove');
});

// تسویه و ثبت سفارش (مهمان هم می‌تواند؛ فقط نام و شماره)
Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout', [CheckoutController::class, 'place'])->middleware('throttle:checkout')->name('checkout.place');
// کد تخفیف (مرحله‌ی ۹-۳): اعمال و برداشتن؛ محدودیت تعداد تا کسی کدها را حدس نزند
Route::post('/checkout/discount', [CheckoutController::class, 'applyDiscount'])->middleware('throttle:discount-code')->name('checkout.discount.apply');
Route::post('/checkout/discount/remove', [CheckoutController::class, 'removeDiscount'])->name('checkout.discount.remove');

// صفحه‌ی سفارش با uuid (حدس‌زدنی نیست) و پیگیری با شماره‌ی سفارش + موبایل
Route::get('/order/{uuid}', [OrderController::class, 'show'])->whereUuid('uuid')->name('order.show');
Route::get('/track', [OrderController::class, 'trackForm'])->name('order.track');

// پرداخت آنلاین حساب‌پی (مرحله‌ی ۵). برگشت مرورگر هیچ وضعیتی را عوض نمی‌کند؛ فقط پیام امضاشده‌ی سرور.
Route::middleware('throttle:online-payment')->group(function () {
    Route::post('/order/{uuid}/pay', [OnlinePaymentController::class, 'pay'])->whereUuid('uuid')->name('order.pay');
    Route::post('/order/{uuid}/pay/cash', [OnlinePaymentController::class, 'switchToCash'])->whereUuid('uuid')->name('order.pay.cash');
});
Route::get('/payment/hesabpay/{payment}/return', [OnlinePaymentController::class, 'returned'])->whereUuid('payment')->name('payment.hesabpay.return');
Route::get('/payment/hesabpay/{payment}/failed', [OnlinePaymentController::class, 'failed'])->whereUuid('payment')->name('payment.hesabpay.failed');
Route::post('/webhooks/hesabpay', HesabPayWebhookController::class)->middleware('throttle:payment-webhook')->name('webhooks.hesabpay');
Route::post('/track', [OrderController::class, 'track'])->middleware('throttle:order-track')->name('order.track.submit');

// دسته‌بندی اجناس
Route::get('/categories', [CategoryController::class, 'index'])->name('categories');
Route::get('/category/{slug}', [CategoryController::class, 'show'])
    ->where('slug', '[^/]+')
    ->name('category.show');

// ورود و ثبت‌نام مشتری (با شماره‌ی تلفن)
Route::middleware('guest:customer')->group(function () {
    Route::get('/login', [CustomerAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [CustomerAuthController::class, 'login'])->middleware('throttle:customer-auth');
    Route::get('/register', [CustomerAuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [CustomerAuthController::class, 'register'])->middleware('throttle:customer-auth');
});

Route::middleware('auth:customer')->group(function () {
    Route::post('/logout', [CustomerAuthController::class, 'logout'])->name('logout');

    // حساب کاربری
    Route::get('/account', [AccountController::class, 'show'])->name('account');
    Route::get('/account/orders', [OrderController::class, 'mine'])->name('account.orders');
    Route::put('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->name('account.password');
    Route::get('/account/addresses', [AddressController::class, 'index'])->name('account.addresses');
    Route::delete('/account/addresses/{address}', [AddressController::class, 'destroy'])->whereNumber('address')->name('account.addresses.destroy');

    // پیام‌های درون سایت (۸ قوس ۱۴۰۵): فقط پیام‌های خود همین مشتری
    Route::get('/account/notifications', [NotificationController::class, 'index'])->name('account.notifications');
    Route::post('/account/notifications/read-all', [NotificationController::class, 'readAll'])->name('account.notifications.read-all');
    Route::delete('/account/notifications', [NotificationController::class, 'clear'])->name('account.notifications.clear');
    Route::get('/account/notifications/{id}/open', [NotificationController::class, 'open'])->whereUuid('id')->name('account.notifications.open');
    Route::post('/account/notifications/{id}/read', [NotificationController::class, 'read'])->whereUuid('id')->name('account.notifications.read');
    Route::delete('/account/notifications/{id}', [NotificationController::class, 'destroy'])->whereUuid('id')->name('account.notifications.destroy');

    // ثبت‌نام فروشنده (چهار قدم)
    Route::get('/sell/onboarding', [SellerOnboardingController::class, 'index'])->name('seller.onboarding');
    Route::get('/sell/onboarding/{step}', [SellerOnboardingController::class, 'show'])
        ->whereIn('step', ['info', 'address', 'rules', 'review'])
        ->name('seller.step');
    Route::post('/sell/onboarding/info', [SellerOnboardingController::class, 'saveInfo'])->name('seller.info');
    Route::post('/sell/onboarding/address', [SellerOnboardingController::class, 'saveAddress'])->name('seller.address');
    Route::post('/sell/onboarding/rules', [SellerOnboardingController::class, 'acceptRules'])->name('seller.rules');
    Route::post('/sell/onboarding/submit', [SellerOnboardingController::class, 'submit'])->name('seller.submit');
});

// معرفی «در بازارک بفروشید» (برای همه)
Route::get('/sell', [SellerController::class, 'landing'])->name('seller.landing');
Route::get('/sell/commissions', [SellerController::class, 'commissions'])->name('seller.commissions');
