<?php

use App\Enums\AdminPermission;
use App\Http\Controllers\AdminInvitationController;
use App\Http\Controllers\BarracksRegistrationController;
use App\Http\Controllers\BirthdayController;
use App\Http\Controllers\CheckInController;
use App\Http\Controllers\CheckoutEventController;
use App\Http\Controllers\CouponController;
use App\Http\Controllers\DiscoRunController;
use App\Http\Controllers\FoundersController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MailPreviewController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaceSettersController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TicketsLeftController;
use App\Http\Controllers\TrackedLinkController;
use App\Http\Middleware\EnsureBarracksRegistrationIsOpen;
use App\Http\Middleware\EnsureCanCheckTicketsIn;
use App\Http\Middleware\IdentifyVisitor;
use Illuminate\Support\Facades\Route;

// Every public page notes where its visitor came from, so whichever page they land on, the tickets credit the right place.
Route::middleware(IdentifyVisitor::class)->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::get('/founders', FoundersController::class)->name('founders');
    Route::get('/pace-setters', PaceSettersController::class)->name('pace-setters');
    Route::get('/gallery', GalleryController::class)->name('gallery');
    Route::get('/silent-disco-run', DiscoRunController::class)->name('disco-run');
});
Route::permanentRedirect('/disco-run', '/silent-disco-run');

// Tracked links: a short address for each place a link is shared, which counts the tap and sends the visitor on with
// that place's tags. An address that doesn't exist (a typo, or a link that was deleted) still lands on the tickets.
Route::get('/go/{trackedLink:slug}', TrackedLinkController::class)
    ->missing(fn () => redirect()->route('disco-run'))
    ->name('tracked-links.show');

// Selar's embed widgets drawn on this site, for testing them (config lri.selar_embed). Local only: never on the live site.
if (app()->environment('local')) {
    Route::view('/selar-widgets', 'selar-widgets')->name('selar-widgets');
}

Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/site.webmanifest', [SeoController::class, 'manifest'])->name('manifest');
Route::get('/{oldAssetAddress}', [SeoController::class, 'redirectToBucket'])
    ->where('oldAssetAddress', 'favicon\.ico|favicon\.svg|apple-touch-icon\.png|icon-192\.png|icon-512\.png|images/.+');

Route::get('/birthdays/share', [BirthdayController::class, 'create'])->name('birthdays.create');
Route::post('/birthdays', [BirthdayController::class, 'store'])
    ->middleware('throttle:birthday-submissions')
    ->name('birthdays.store');
Route::get('/birthdays', fn () => redirect('/admin/birthdays'));

Route::middleware(EnsureBarracksRegistrationIsOpen::class)->group(function () {
    Route::get('/akobo/barracks', [BarracksRegistrationController::class, 'create'])->name('barracks.create');
    Route::post('/akobo/barracks', [BarracksRegistrationController::class, 'store'])
        ->middleware('throttle:barracks-registrations')
        ->name('barracks.store');
    Route::post('/akobo/barracks/passport', [BarracksRegistrationController::class, 'uploadPassport'])
        ->middleware('throttle:barracks-passports')
        ->name('barracks.passport');
    Route::get('/akobo/barracks/registrations', fn () => redirect('/admin/barracks-registrations'));
    Route::get('/akobo/barracks/registrations/print/{registration?}', [BarracksRegistrationController::class, 'print'])
        ->middleware(['auth', 'can:'.AdminPermission::ManageBarracksRegistrations->value])
        ->name('barracks.print');
});

Route::post('/silent-disco-run/tickets', [OrderController::class, 'store'])
    ->middleware(['throttle:order-placements', IdentifyVisitor::class])
    ->name('orders.store');
Route::get('/silent-disco-run/tickets/left', TicketsLeftController::class)
    ->middleware('throttle:tickets-left-checks')
    ->name('tickets.left');
Route::post('/silent-disco-run/coupons', CouponController::class)
    ->middleware('throttle:coupon-checks')
    ->name('coupons.check');
Route::post('/checkout-events', CheckoutEventController::class)
    ->middleware(['throttle:checkout-events', IdentifyVisitor::class])
    ->name('checkout-events.store');
Route::middleware(['signed:checkout_id', IdentifyVisitor::class])->group(function () {
    Route::get('/orders/{order:reference}', [OrderController::class, 'show'])
        ->middleware('throttle:order-pages')
        ->name('orders.show');
    Route::get('/orders/{order:reference}/status', [OrderController::class, 'status'])
        ->middleware('throttle:order-status-checks')
        ->name('orders.status');
    Route::post('/orders/{order:reference}/payments', [OrderController::class, 'pay'])
        ->middleware('throttle:order-payments')
        ->name('orders.pay');
});

Route::get('/orders/{order:reference}/pick-up', [OrderController::class, 'pickUp'])
    ->middleware(['signed', 'throttle:order-pages', IdentifyVisitor::class])
    ->name('orders.pick-up');

Route::get('/receipts/{order:receipt_token}', [OrderController::class, 'receipt'])->name('receipts.show');
Route::scopeBindings()->middleware('throttle:ticket-changes')->prefix('/receipts/{order:receipt_token}/tickets/{ticket}')->group(function () {
    Route::put('/', [TicketController::class, 'update'])->name('receipts.tickets.update');
    Route::post('/link', [TicketController::class, 'shareLink'])->name('receipts.tickets.share-link');
    Route::delete('/link', [TicketController::class, 'cancelLink'])->name('receipts.tickets.cancel-link');
    Route::post('/reissue', [TicketController::class, 'reissue'])->name('receipts.tickets.reissue');
});

Route::get('/tickets/{ticket:claim_token}', [TicketController::class, 'show'])->name('tickets.show');
Route::get('/tickets/{ticket:claim_token}/qr.png', [TicketController::class, 'qrCode'])->name('tickets.qr-code');
Route::post('/tickets/{ticket:claim_token}', [TicketController::class, 'claim'])
    ->middleware('throttle:ticket-claims')
    ->name('tickets.claim');

Route::prefix('/invitations/{token}')->group(function () {
    Route::get('/', [AdminInvitationController::class, 'show'])
        ->middleware('throttle:invitation-pages')
        ->name('invitations.show');
    Route::post('/', [AdminInvitationController::class, 'accept'])
        ->middleware('throttle:invitation-answers')
        ->name('invitations.accept');
    Route::get('/decline', [AdminInvitationController::class, 'confirmDecline'])
        ->middleware('throttle:invitation-pages')
        ->name('invitations.decline-form');
    Route::post('/decline', [AdminInvitationController::class, 'decline'])
        ->middleware('throttle:invitation-answers')
        ->name('invitations.decline');
});

// The check-in scanner for staff on the gate. It isn't part of the admin, but only people who can use the headset desk
// get in: anyone else with the link is sent to the home page. Phones fetch its manifest and service worker without
// signing in, so those two are open, and the home-screen app starts at a page that can send staff to sign in.
Route::get('/check-in/start', [CheckInController::class, 'start'])->name('check-in.start');
Route::get('/check-in/manifest.webmanifest', [CheckInController::class, 'manifest'])->name('check-in.manifest');
Route::get('/check-in/service-worker.js', [CheckInController::class, 'serviceWorker'])->name('check-in.service-worker');
Route::middleware(EnsureCanCheckTicketsIn::class)->group(function () {
    Route::get('/check-in', [CheckInController::class, 'show'])->name('check-in');
    Route::post('/check-in/scans', [CheckInController::class, 'scan'])
        ->middleware('throttle:check-in-scans')
        ->name('check-in.scans');
});

Route::post('/webhooks/payments/{provider}', PaymentWebhookController::class)
    ->whereIn('provider', ['bachs'])
    ->middleware('throttle:payment-webhooks')
    ->name('webhooks.payments');

if (! app()->isProduction()) {
    Route::get('/mail-previews/admin-invitation/{page}', [MailPreviewController::class, 'invitationPage'])
        ->whereIn('page', ['accept', 'decline'])
        ->name('mail-previews.invitation-page');
    Route::get('/mail-previews/abandoned-order/pick-up', [MailPreviewController::class, 'pickUpPage'])
        ->middleware(IdentifyVisitor::class)
        ->name('mail-previews.pick-up');
    Route::get('/mail-previews/{preview?}', [MailPreviewController::class, 'index'])->name('mail-previews.index');
    Route::get('/mail-previews/{preview}/render', [MailPreviewController::class, 'show'])->name('mail-previews.show');
}
