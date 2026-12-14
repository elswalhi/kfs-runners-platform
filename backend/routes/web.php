<?php

use App\Http\Controllers\Api\PublicPromoCodeController;
use App\Http\Controllers\Web\AdminWebAuthController;
use App\Http\Controllers\Web\AdminEventController;
use App\Http\Controllers\Web\AdminEventInvitationController;
use App\Http\Controllers\Web\AdminAgeGroupController;
use App\Http\Controllers\Web\AdminWebController;
use App\Http\Controllers\Web\PublicEventController;
use App\Http\Controllers\Web\PublicSiteMediaController;
use App\Http\Controllers\Web\PublicSiteController;
use App\Http\Controllers\Web\RunnerAccountController;
use App\Http\Controllers\Web\BusBookingController;
use App\Http\Controllers\Web\AdminBusBookingController;
use App\Http\Controllers\Web\ShopController;
use App\Http\Controllers\Web\AdminShopController;
use App\Http\Controllers\Web\AdminShopOrderDetailController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicSiteController::class, 'home'])->name('home');
Route::get('/event', [PublicSiteController::class, 'event'])->name('event');
Route::get('/events', [PublicEventController::class, 'index'])->name('events.index');
Route::get('/events/{event:slug}', [PublicEventController::class, 'show'])->name('events.show');
Route::get('/event-photos/{photo}', [PublicEventController::class, 'photo'])->name('event-photos.show');
Route::get('/events/{event:slug}/register', [PublicSiteController::class, 'registerForEvent'])->name('events.register');
Route::get('/login', fn () => redirect()->route('admin.login'))->name('login');
Route::get('/register', [PublicSiteController::class, 'register'])->name('register');
Route::get('/zayed-bus', [BusBookingController::class, 'create'])->name('bus.create');
Route::post('/zayed-bus', [BusBookingController::class, 'store'])->middleware('throttle:10,1')->name('bus.store');
Route::get('/zayed-bus/payment', [BusBookingController::class, 'paymentReturn'])->name('bus.return');
Route::get('/zayed-bus/status/{reference}', [BusBookingController::class, 'status'])->middleware('throttle:30,1')->name('bus.status');
Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
Route::get('/shop/images/{image}', [ShopController::class, 'image'])->name('shop.image');
Route::get('/shop/cart', [ShopController::class, 'cart'])->name('shop.cart');
Route::post('/shop/cart', [ShopController::class, 'add'])->name('shop.cart.add');
Route::delete('/shop/cart/{variant}', [ShopController::class, 'remove'])->name('shop.cart.remove');
Route::post('/shop/checkout', [ShopController::class, 'checkout'])->middleware('throttle:10,1')->name('shop.checkout');
Route::get('/shop/payment', [ShopController::class, 'paymentReturn'])->name('shop.return');
Route::get('/shop/order/{reference}', [ShopController::class, 'status'])->middleware('throttle:30,1')->name('shop.status');
Route::get('/shop/product/{product}', [ShopController::class, 'show'])->name('shop.show');
Route::post('/register', [PublicSiteController::class, 'storeRegistration'])->middleware('throttle:10,1')->name('register.store');
Route::prefix('runner')->name('runner.')->group(function () {
    Route::get('/sign-in', [RunnerAccountController::class, 'login'])->name('login');
    Route::post('/code/send', [RunnerAccountController::class, 'sendCode'])->name('code.send');
    Route::get('/verify', [RunnerAccountController::class, 'verify'])->name('verify');
    Route::post('/code/verify', [RunnerAccountController::class, 'verifyCode'])->name('code.verify');
    Route::get('/account', [RunnerAccountController::class, 'account'])->name('account');
    Route::patch('/account/profile', [RunnerAccountController::class, 'updateProfile'])->name('profile.update');
    Route::get('/account/registration-details', [RunnerAccountController::class, 'registrationDetails'])->name('registration-details');
    Route::post('/sign-out', [RunnerAccountController::class, 'logout'])->name('logout');
});
Route::post('/promo-codes/validate', [PublicPromoCodeController::class, 'validateCode'])->middleware('throttle:30,1')->name('promo-codes.validate');
Route::get('/site-media/{page}/{slot}', [PublicSiteMediaController::class, 'show'])
    ->where(['page' => 'home|event|register', 'slot' => '[a-z0-9_-]+'])
    ->name('site-media.show');
Route::get('/site-video/{page}/{slot}', [PublicSiteMediaController::class, 'showVideo'])
    ->where(['page' => 'event|register', 'slot' => 'hero'])
    ->name('site-video.show');

Route::get('/locale/{locale}', function (string $locale) {
    if (in_array($locale, ['en', 'ar'], true)) {
        session(['locale' => $locale]);
    }
    return back();
})->name('locale.switch');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminWebAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminWebAuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::post('/logout', [AdminWebAuthController::class, 'logout'])->name('logout');
        Route::get('/shop', [AdminShopController::class, 'index'])->name('shop.index');
        Route::post('/shop/products', [AdminShopController::class, 'store'])->name('shop.products.store');
        Route::put('/shop/products/{product}', [AdminShopController::class, 'update'])->name('shop.products.update');
        Route::post('/shop/products/{product}/variants', [AdminShopController::class, 'variant'])->name('shop.variants.store');
        Route::post('/shop/products/{product}/images', [AdminShopController::class, 'image'])->name('shop.images.store');
        Route::delete('/shop/products/{product}/images/{image}', [AdminShopController::class, 'deleteImage'])->name('shop.images.destroy');
        Route::put('/shop/settings', [AdminShopController::class, 'settings'])->name('shop.settings');
        Route::get('/shop/orders', [AdminShopController::class, 'orders'])->name('shop.orders');
        Route::post('/shop/orders', [AdminShopController::class, 'storeOrder'])->name('shop.orders.store');
        Route::get('/shop/orders/export', [AdminShopController::class, 'export'])->name('shop.orders.export');
        Route::get('/shop/orders/{order}', AdminShopOrderDetailController::class)->name('shop.orders.show');
        Route::delete('/shop/orders/{order}', [AdminShopController::class, 'destroy'])->name('shop.orders.destroy');
        Route::patch('/shop/orders/{order}/restore', [AdminShopController::class, 'restore'])->name('shop.orders.restore');
        Route::get('/shop/sales', [AdminShopController::class, 'sales'])->name('shop.sales');
        Route::get('/shop/orders/{order}/receipt', [AdminShopController::class, 'receipt'])->name('shop.orders.receipt');
        Route::get('/shop/orders/{order}/receipt/download', [AdminShopController::class, 'downloadReceipt'])->name('shop.orders.receipt.download');
        Route::patch('/shop/orders/{order}', [AdminShopController::class, 'order'])->name('shop.orders.update');
        Route::get('/', [AdminWebController::class, 'dashboard'])->name('dashboard');
        Route::get('/bus-bookings', [AdminBusBookingController::class, 'index'])->name('bus.index');
        Route::post('/bus-bookings', [AdminBusBookingController::class, 'store'])->name('bus.store');
        Route::get('/bus-bookings/export', [AdminBusBookingController::class, 'export'])->name('bus.export');
        Route::get('/bus-bookings/{booking}', [AdminBusBookingController::class, 'show'])->name('bus.show');
        Route::put('/bus-bookings/price', [AdminBusBookingController::class, 'updatePrice'])->name('bus.price');
        Route::delete('/bus-bookings/{booking}', [AdminBusBookingController::class, 'destroy'])->name('bus.destroy');
        Route::patch('/bus-bookings/{booking}/restore', [AdminBusBookingController::class, 'restore'])->name('bus.restore');
        Route::patch('/bus-bookings/{booking}/payment', [AdminBusBookingController::class, 'updatePayment'])->name('bus.payment');
        Route::get('/bus-bookings/{booking}/receipt', [AdminBusBookingController::class, 'receipt'])->name('bus.receipt');
        Route::get('/bus-bookings/{booking}/receipt/preview', [AdminBusBookingController::class, 'receiptPreview'])->name('bus.receipt.preview');
        Route::get('/export-overview', [AdminWebController::class, 'exportOverview'])->name('export-overview');
        Route::post('/registrations/clear-all', [AdminWebController::class, 'clearAllRegistrations'])->middleware('throttle:1,1')->name('registrations.clear-all');
        Route::get('/registrations', [AdminWebController::class, 'registrations'])->name('registrations');
        Route::post('/registrations/send-qr-reminders', [AdminWebController::class, 'sendQrRemindersToPaidRunners'])->middleware('throttle:1,10')->name('registrations.send-qr-reminders');
        Route::get('/registrations/export', [AdminWebController::class, 'exportRegistrations'])->name('registrations.export');
        Route::get('/registrations/{registration}', [AdminWebController::class, 'registration'])->name('registrations.show');
        Route::post('/registrations/{registration}/send-qr', [AdminWebController::class, 'sendRegistrationQr'])->middleware('throttle:5,1')->name('registrations.send-qr');
        Route::patch('/registrations/{registration}', [AdminWebController::class, 'updateRegistration'])->name('registrations.update');
        Route::post('/registrations/{registration}/kit-pickup', [AdminWebController::class, 'confirmKitPickup'])->name('registrations.kit-pickup');
        Route::get('/registrations/{registration}/document', [AdminWebController::class, 'registrationDocument'])->name('registrations.document');
        Route::get('/payments', [AdminWebController::class, 'payments'])->name('payments');
        Route::get('/races', [AdminWebController::class, 'races'])->name('races');
        Route::get('/age-groups', [AdminAgeGroupController::class, 'index'])->name('age-groups');
        Route::post('/age-groups', [AdminAgeGroupController::class, 'store'])->name('age-groups.store');
        Route::put('/age-groups/{ageGroup}', [AdminAgeGroupController::class, 'update'])->name('age-groups.update');
        Route::delete('/age-groups/{ageGroup}', [AdminAgeGroupController::class, 'destroy'])->name('age-groups.destroy');
        Route::post('/races', [AdminWebController::class, 'storeRace'])->name('races.store');
        Route::put('/races/{race}', [AdminWebController::class, 'updateRace'])->name('races.update');
        Route::delete('/races/{race}', [AdminWebController::class, 'deleteRace'])->name('races.destroy');
        Route::get('/events', [AdminEventController::class, 'index'])->name('events.index');
        Route::get('/events/switch', [AdminEventController::class, 'switchEvent'])->name('events.switch');
        Route::get('/events/create', [AdminEventController::class, 'create'])->name('events.create');
        Route::post('/events', [AdminEventController::class, 'store'])->name('events.store');
        Route::get('/events/{event}/configure', [AdminEventController::class, 'configure'])->name('events.configure');
        Route::get('/events/{event}/invitations', [AdminEventInvitationController::class, 'index'])->name('events.invitations.index');
        Route::post('/events/{event}/invitations', [AdminEventInvitationController::class, 'store'])->name('events.invitations.store');
        Route::get('/events/{event}/invitations/generated', [AdminEventInvitationController::class, 'generated'])->name('events.invitations.generated');
        Route::patch('/events/{event}/invitations/{invitation}/revoke', [AdminEventInvitationController::class, 'revoke'])->name('events.invitations.revoke');
        Route::put('/events/{event}/settings', [AdminEventController::class, 'updateSettings'])->name('events.settings.update');
        Route::post('/events/{event}/races', [AdminEventController::class, 'storeRace'])->name('events.races.store');
        Route::put('/events/{event}/races/{race}', [AdminEventController::class, 'updateRace'])->name('events.races.update');
        Route::delete('/events/{event}/races/{race}', [AdminEventController::class, 'destroyRace'])->name('events.races.destroy');
        Route::get('/events/{event}/edit', [AdminEventController::class, 'edit'])->name('events.edit');
        Route::put('/events/{event}', [AdminEventController::class, 'update'])->name('events.update');
        Route::delete('/events/{event}', [AdminEventController::class, 'destroy'])->name('events.destroy');
        Route::post('/events/{event}/photos', [AdminEventController::class, 'addPhotos'])->name('events.photos.store');
        Route::post('/events/{event}/drive-sync', [AdminEventController::class, 'syncDrivePhotos'])->name('events.drive.sync');
        Route::get('/events/{event}/photos/{photo}/preview', [AdminEventController::class, 'photoPreview'])->name('events.photos.preview');
        Route::patch('/events/{event}/photos/{photo}/cover', [AdminEventController::class, 'setCover'])->name('events.photos.cover');
        Route::delete('/events/{event}/photos/{photo}', [AdminEventController::class, 'deletePhoto'])->name('events.photos.destroy');
        Route::get('/pricing', [AdminWebController::class, 'pricing'])->name('pricing');
        Route::post('/pricing', [AdminWebController::class, 'storePrice'])->name('pricing.store');
        Route::put('/pricing/{raceKitPrice}', [AdminWebController::class, 'updatePrice'])->name('pricing.update');
        Route::delete('/pricing/{raceKitPrice}', [AdminWebController::class, 'deletePrice'])->name('pricing.destroy');
        Route::get('/promo-codes', [AdminWebController::class, 'promoCodes'])->name('promo-codes');
        Route::post('/promo-codes', [AdminWebController::class, 'storePromoCode'])->name('promo-codes.store');
        Route::patch('/promo-codes/{promoCode}', [AdminWebController::class, 'updatePromoCode'])->name('promo-codes.update');
        Route::patch('/promo-codes/{promoCode}/toggle', [AdminWebController::class, 'togglePromoCode'])->name('promo-codes.toggle');
        Route::delete('/promo-codes/{promoCode}', [AdminWebController::class, 'deletePromoCode'])->name('promo-codes.destroy');
        Route::get('/localization', [AdminWebController::class, 'localization'])->name('localization');
        Route::post('/localization', [AdminWebController::class, 'updateLocalization'])->name('localization.update');
        Route::post('/localization/translations', [AdminWebController::class, 'updateTranslations'])->name('localization.translations');
        Route::get('/event-settings', [AdminWebController::class, 'eventSettings'])->name('event-settings');
        Route::post('/event-settings', [AdminWebController::class, 'updateEventSettings'])->name('event-settings.update');
        Route::get('/qr-settings', [AdminWebController::class, 'qrSettings'])->name('qr-settings');
        Route::post('/qr-settings', [AdminWebController::class, 'updateQrSettings'])->name('qr-settings.update');
        Route::get('/site-media', [AdminWebController::class, 'siteMedia'])->name('site-media');
        Route::post('/site-media/{page}/{slot}', [AdminWebController::class, 'updateSiteMedia'])->name('site-media.update');
        Route::delete('/site-media/{page}/{slot}', [AdminWebController::class, 'deleteSiteMedia'])->name('site-media.destroy');
        Route::post('/site-media/videos/{page}/{slot}', [AdminWebController::class, 'updateSiteVideo'])->name('site-media.videos.update');
        Route::delete('/site-media/videos/{page}/{slot}', [AdminWebController::class, 'deleteSiteVideo'])->name('site-media.videos.destroy');
        Route::get('/team-import', [AdminWebController::class, 'teamImport'])->name('team-import');
        Route::post('/team-import', [AdminWebController::class, 'importTeam'])->middleware('throttle:10,1')->name('team-import.store');
    });
});
