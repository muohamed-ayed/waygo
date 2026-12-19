<?php


use App\Http\Controllers\Admin\IntercityAdminController;
use App\Http\Controllers\AssistantController;
use App\Http\Controllers\CaptainProfileController;
use App\Http\Controllers\CaptainTripController;
use App\Http\Controllers\IntercityController;
use App\Http\Controllers\Auth\PhoneVerificationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PlaceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PromoController;
use App\Http\Controllers\RideChatController;
use App\Http\Controllers\RideController;
use App\Http\Controllers\SafetyController;
use App\Http\Controllers\TourController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class);
Route::get('/lang/{locale}', [LocaleController::class, 'switch'])->name('locale.switch');

Route::get('/track/{token}', [SafetyController::class, 'shareView'])->name('share.view');
Route::get('/track/{token}/data', [SafetyController::class, 'shareData'])->middleware('throttle:60,1,share.data')->name('share.data');

Route::view('/terms', 'pages.terms')->name('terms');
Route::get('/tiles/{z}/{x}/{y}.jpg', function () {
    return response(base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAA0JCgsKCA0LCgsODg0PEyAVExISEyccHhcgLikxMC4pLSwzOko+MzZGNywtQFdBRkxOUlNSMj5aYVpQYEpRUk//2wBDAQ4ODhMREyYVFSZPNS01T09PT09PT09PT09PT09PT09PT09PT09PT09PT09PT09PT09PT09PT09PT09PT09PT0//wAARCAAIAAgDASIAAhEBAxEB/8QAHwAAAQUBAQEBAQEAAAAAAAAAAAECAwQFBgcICQoL/8QAtRAAAgEDAwIEAwUFBAQAAAF9AQIDAAQRBRIhMUEGE1FhByJxFDKBkaEII0KxwRVS0fAkM2JyggkKFhcYGRolJicoKSo0NTY3ODk6Q0RFRkdISUpTVFVWV1hZWmNkZWZnaGlqc3R1dnd4eXqDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uHi4+Tl5ufo6erx8vP09fb3+Pn6/8QAHwEAAwEBAQEBAQEBAQAAAAAAAAECAwQFBgcICQoL/8QAtREAAgECBAQDBAcFBAQAAQJ3AAECAxEEBSExBhJBUQdhcRMiMoEIFEKRobHBCSMzUvAVYnLRChYkNOEl8RcYGRomJygpKjU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6goOEhYaHiImKkpOUlZaXmJmaoqOkpaanqKmqsrO0tba3uLm6wsPExcbHyMnK0tPU1dbX2Nna4uPk5ebn6Onq8vP09fb3+Pn6/9oADAMBAAIRAxEAPwDfoooriNz/2Q=='), 200, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'public, max-age=86400']);
})->whereNumber(['z', 'x', 'y']);
Route::get('/tiles-labels/{z}/{x}/{y}.png', function () {
    return response(base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='), 200, ['Content-Type' => 'image/png', 'Cache-Control' => 'public, max-age=86400']);
})->whereNumber(['z', 'x', 'y']);

Route::view('/privacy', 'pages.privacy')->name('privacy');

Route::middleware(['auth'])->group(function () {
    Route::get('/verify-phone', [PhoneVerificationController::class, 'show'])->name('phone.verify');
    Route::post('/verify-phone', [PhoneVerificationController::class, 'verify'])->middleware('throttle:10,1,phone.verify')->name('phone.verify.submit');
    Route::post('/verify-phone/resend', [PhoneVerificationController::class, 'resend'])->middleware('throttle:3,1,phone.resend')->name('phone.verify.resend');
});

// Public sitemap: only pages a visitor can open without an account.
Route::get('/sitemap.xml', function () {
    $urls = [url('/'), route('login'), route('register')];
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($urls as $u) {
        $xml .= '  <url><loc>' . e($u) . '</loc><changefreq>weekly</changefreq></url>' . "\n";
    }
    $xml .= '</urlset>' . "\n";

    return response($xml, 200, ['Content-Type' => 'application/xml']);
})->name('sitemap');

Route::middleware(['auth', 'verified', 'phone.verified'])->group(function () {
    // Guided first-run tour: remembers that this user finished the tour for their role.
    Route::post('/tour/seen', [TourController::class, 'seen'])->name('tour.seen');

Route::get('/dashboard', fn () => redirect()->route(auth()->user()?->homeRouteName() ?? 'rides.index'))->name('dashboard');
    Route::redirect('/admin/dashboard', '/rides')->name('admin.dashboard');

    // Rides
    Route::get('/rides', [RideController::class, 'index'])->name('rides.index');
    Route::post('/rides', [RideController::class, 'store'])->middleware('throttle:20,1,rides.store')->name('rides.store');
    Route::post('/rides/route-estimate', [RideController::class, 'routeEstimate'])->middleware('throttle:40,1,rides.route')->name('rides.route');
    Route::post('/rides/intercity', [RideController::class, 'storeIntercity'])->middleware('throttle:20,1,rides.intercity')->name('rides.intercity');
    Route::get('/places/search', [PlaceController::class, 'search'])->middleware('throttle:60,1,places.search')->name('places.search');
    Route::get('/places/reverse', [PlaceController::class, 'reverse'])->middleware('throttle:60,1,places.reverse')->name('places.reverse');
    Route::get('/places/nearby', [PlaceController::class, 'nearby'])->middleware('throttle:60,1,places.nearby')->name('places.nearby');
    Route::patch('/rides/{ride}/status', [RideController::class, 'updateStatus'])->middleware('throttle:60,1,rides.status')->name('rides.status');
    Route::post('/rides/{ride}/cancel-notice', [RideController::class, 'dismissCancellationNotice'])->middleware('throttle:30,1,rides.notice')->name('rides.cancel-notice');
    Route::patch('/rides/{ride}/stage', [RideController::class, 'updateStage'])->middleware('throttle:60,1,rides.stage')->name('rides.stage');
    Route::patch('/rides/{ride}/confirm-start', [RideController::class, 'confirmStart'])->middleware('throttle:30,1,rides.confirm')->name('rides.confirm-start');
    Route::patch('/rides/{ride}/no-show', [RideController::class, 'noShow'])->middleware('throttle:30,1,rides.noshow')->name('rides.no-show');
    Route::post('/admin/drivers/{id}/settle', [RideController::class, 'settleDriver'])->middleware('role:admin')->whereNumber('id')->name('admin.drivers.settle');
    Route::get('/rides/{ride}/live', [RideController::class, 'live'])->middleware('throttle:60,1,rides.live')->name('rides.live');
    Route::get('/rides/{ride}/tracking', [RideController::class, 'tracking'])->middleware('throttle:60,1,rides.tracking')->name('rides.tracking');
    Route::get('/rides/{ride}/route', [RideController::class, 'routeLeg'])->middleware('throttle:30,1,rides.leg')->name('rides.leg');
    Route::post('/rides/{ride}/rating', [RideController::class, 'rate'])->name('rides.rating');



    // Safety, receipts, wallet
    Route::post('/passenger/location', [SafetyController::class, 'passengerLocation'])->middleware('throttle:90,1,passenger.location')->name('passenger.location');
    Route::get('/rides/{ride}/receipt', [SafetyController::class, 'receipt'])->name('rides.receipt');
    Route::post('/wallet/topup', [SafetyController::class, 'topUp'])->middleware('throttle:10,1')->name('wallet.topup');

    // Payments: one simulated gateway behind a per-method checkout (card, Vodafone Cash,
    // InstaPay, Apple Pay). Top-up credits the wallet; a ride payment is refunded to the
    // wallet if the ride is cancelled. Nothing here talks to a real provider.
    Route::post('/pay/topup', [PaymentController::class, 'topup'])->middleware('throttle:10,1,pay.topup')->name('pay.topup');
    Route::get('/pay/{reference}', [PaymentController::class, 'show'])->name('pay.show');
    Route::post('/pay/{reference}/advance', [PaymentController::class, 'advance'])->middleware('throttle:30,1,pay.advance')->name('pay.advance');
    Route::get('/pay/{reference}/receipt', [PaymentController::class, 'receipt'])->name('pay.receipt');
    Route::post('/pay/{reference}/cash', [PaymentController::class, 'cashInstead'])->name('pay.cash');
    Route::post('/rides/{ride}/pay', [PaymentController::class, 'rideStart'])->whereNumber('ride')->name('pay.ride');
    Route::get('/admin/payments', [PaymentController::class, 'admin'])->middleware('role:admin')->name('admin.payments');

    // Assistant
    Route::post('/assistant/ask', [AssistantController::class, 'ask'])->middleware('throttle:20,1,assistant.ask')->name('assistant.ask');
    Route::post('/assistant/voice', [AssistantController::class, 'voice'])->middleware('throttle:10,1,assistant.voice')->name('assistant.voice');
    Route::get('/assistant/voice/{name}', [AssistantController::class, 'voiceFile'])->name('assistant.voice.file');
    Route::post('/assistant/photo', [AssistantController::class, 'photo'])->middleware('throttle:10,1,assistant.photo')->name('assistant.photo');
    Route::get('/assistant/photo/{name}', [AssistantController::class, 'photoFile'])->name('assistant.photo.file');
    Route::post('/assistant/complaint', [AssistantController::class, 'complaint'])->middleware('throttle:10,1,assistant.complaint')->name('assistant.complaint');
    Route::get('/assistant/history', [AssistantController::class, 'history'])->middleware('throttle:60,1,assistant.ask')->name('assistant.history');

    // In-trip chat
    Route::get('/rides/{ride}/messages', [RideChatController::class, 'index'])->middleware('throttle:90,1,rides.messages')->name('rides.messages');
    Route::post('/rides/{ride}/messages', [RideChatController::class, 'store'])->middleware('throttle:30,1,rides.messages.store')->name('rides.messages.store');

    // Captain
    Route::post('/driver/location', [RideController::class, 'updateDriverLocation'])->middleware(['role:city_captain', 'throttle:90,1,driver.location'])->name('driver.location');
    Route::patch('/driver/online', [RideController::class, 'setDriverOnline'])->middleware('role:city_captain')->name('driver.online');
    Route::post('/driver/offers/{id}/decline', [RideController::class, 'declineOffer'])->whereNumber('id')->middleware('role:city_captain')->name('driver.offer.decline');
    Route::get('/driver/requests', [RideController::class, 'driverFeed'])->middleware(['role:city_captain', 'throttle:60,1,driver.feed'])->name('driver.feed');

    // Passenger: live captains around the passenger
    Route::get('/passenger/nearby-captains', [RideController::class, 'nearbyCaptains'])->middleware('throttle:60,1,passenger.captains')->name('passenger.captains');

    // Saved places, support, captain earnings, admin reports
    Route::get('/places/saved', [\App\Http\Controllers\FeatureController::class, 'placesIndex'])->name('places.saved');
    Route::post('/places/saved', [\App\Http\Controllers\FeatureController::class, 'placesStore'])->middleware('throttle:30,1,places.saved.store')->name('places.saved.store');
    Route::delete('/places/saved/{place}', [\App\Http\Controllers\FeatureController::class, 'placesDestroy'])->name('places.saved.destroy');
    Route::get('/support', [\App\Http\Controllers\FeatureController::class, 'supportIndex'])->name('support.index');
    Route::post('/support', [\App\Http\Controllers\FeatureController::class, 'supportStore'])->middleware('throttle:10,1,support.store')->name('support.store');
    Route::get('/support/{ticket}/photo', [\App\Http\Controllers\FeatureController::class, 'supportPhoto'])->name('support.photo');
    Route::get('/support/reply/{reply}/media', [\App\Http\Controllers\FeatureController::class, 'supportReplyMedia'])->name('support.reply.media');
    Route::post('/support/{ticket}/reply', [\App\Http\Controllers\FeatureController::class, 'supportReply'])->name('support.reply');
    Route::post('/support/{ticket}/message', [\App\Http\Controllers\FeatureController::class, 'supportRiderReply'])->name('support.message');
    Route::get('/driver/earnings', [\App\Http\Controllers\FeatureController::class, 'earnings'])->name('driver.earnings');
    Route::get('/admin/reports', [\App\Http\Controllers\FeatureController::class, 'reports'])->middleware('role:admin')->name('admin.reports');
    Route::get('/admin/intercity-numbers', [RideController::class, 'intercityNumbers'])->middleware('role:admin')->name('admin.intercity.numbers');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->middleware('throttle:60,1,notifications.index')->name('notifications.index');
    Route::post('/notifications/read', [NotificationController::class, 'markRead'])->name('notifications.read');

    // Account
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/account', [ProfileController::class, 'destroy'])->name('account.destroy');
    Route::view('/settings', 'pages.settings')->name('settings');
    Route::get('/wallet', [RideController::class, 'wallet'])->name('wallet');
    // Admin
    Route::post('/admin/promos', [PromoController::class, 'store'])->middleware('role:admin')->name('admin.promos.store');
    Route::post('/admin/promos/{promo}/toggle', [PromoController::class, 'toggle'])->middleware('role:admin')->name('admin.promos.toggle');
    Route::post('/admin/demo-mode', [RideController::class, 'toggleDemo'])->middleware('role:admin')->name('admin.demo.toggle');
    Route::put('/admin/pricing', [RideController::class, 'updatePricing'])->middleware('role:admin')->name('admin.pricing.update');
    Route::get('/admin/fleet-locations', [RideController::class, 'fleetLocations'])->middleware('role:admin')->name('admin.fleet');
    // Advancing the demo world is a write, so it gets its own POST instead of riding on a GET.
    Route::post('/admin/demo/tick', [RideController::class, 'demoTick'])->middleware('role:admin')->name('admin.demo.tick');
    Route::get('/admin/snapshot', [RideController::class, 'opsSnapshot'])->middleware(['role:admin', 'throttle:60,1,admin.snapshot'])->name('admin.snapshot');
    Route::get('/admin/zones', [RideController::class, 'zones'])->middleware('role:admin')->name('admin.zones');
    Route::post('/admin/drivers/{id}/approve', [RideController::class, 'approveDriver'])->middleware('role:admin')->name('admin.drivers.approve');
    Route::post('/admin/drivers/{id}/reject', [RideController::class, 'rejectDriver'])->middleware('role:admin')->name('admin.drivers.reject');
    Route::get('/admin/drivers/{driver}/documents/{side}', [RideController::class, 'driverDocument'])->middleware('role:admin')->name('admin.drivers.documents');
});

Route::get('/avatar/{user}', [\App\Http\Controllers\ProfileController::class, 'avatar'])
    ->middleware(['auth'])
    ->name('users.avatar');

// His own ID and licence, shown next to the field that replaces them.
Route::get('/profile/documents/{side}', [\App\Http\Controllers\ProfileController::class, 'document'])
    ->middleware(['auth'])
    ->name('profile.document');


/* ------------------------------------------------------------------ *
 |  Intercity microbus: station board, seat booking, captain console
 * ------------------------------------------------------------------ */

Route::middleware(['auth', 'verified', 'phone.verified'])->group(function () {
    /* The nav item says "between the centres and the villages", so it opens the question first:
       centres or villages? The board itself lives one step further in. */
    Route::get('/intercity', [IntercityController::class, 'choose'])->name('intercity.index');

    Route::get('/intercity/centres', [IntercityController::class, 'index'])
        ->defaults('service', 'centres')->name('intercity.centres');
    // The villages service has its own page: its own stations, its own lines, its own fares.
    Route::get('/intercity/villages', [IntercityController::class, 'index'])
        ->defaults('service', 'villages')->name('intercity.villages');
    Route::get('/intercity/station/{station:slug}', [IntercityController::class, 'station'])->name('intercity.station');
    Route::post('/intercity/station/{station:slug}/turn', [IntercityController::class, 'joinTurn'])
        ->middleware('throttle:20,1,intercity.turn')->name('intercity.turn.join');
    Route::post('/intercity/turn/{turn}/leave', [IntercityController::class, 'leaveTurn'])->name('intercity.turn.leave');
    Route::get('/intercity/trip/{trip}', [IntercityController::class, 'trip'])->whereNumber('trip')->name('intercity.trip');
    Route::post('/intercity/trip/{trip}/book', [IntercityController::class, 'book'])
        ->whereNumber('trip')->middleware('throttle:12,1,intercity.book')->name('intercity.book');
    Route::get('/intercity/bookings', [IntercityController::class, 'bookings'])->name('intercity.bookings');
    // After the deposit: board at the station, or at a point on the line.
    Route::get('/intercity/bookings/{booking}/deposit', [IntercityController::class, 'deposit'])
        ->whereNumber('booking')->name('intercity.deposit');
    Route::post('/intercity/bookings/{booking}/deposit', [IntercityController::class, 'payDeposit'])
        ->whereNumber('booking')->middleware('throttle:10,1,intercity.deposit')->name('intercity.deposit.pay');
    Route::get('/intercity/bookings/{booking}/pickup', [IntercityController::class, 'pickup'])
        ->whereNumber('booking')->name('intercity.pickup');
    Route::post('/intercity/bookings/{booking}/pickup', [IntercityController::class, 'savePickup'])
        ->whereNumber('booking')->name('intercity.pickup.save');
    Route::post('/intercity/bookings/{booking}/cancel', [IntercityController::class, 'cancel'])
        ->whereNumber('booking')->name('intercity.cancel');
    Route::get('/intercity/bookings/{booking}/eta', [IntercityController::class, 'eta'])
        ->whereNumber('booking')->middleware('throttle:120,1,intercity.eta')->name('intercity.eta');

    Route::get('/vehicle-photos/{photo}', [CaptainProfileController::class, 'photo'])
        ->whereNumber('photo')->name('vehicle.photo');

    // The microbus console is the station captain's screen. A city captain never sees it.
    Route::middleware(['role:station_captain'])->group(function () {
        Route::get('/captain/trips', [CaptainTripController::class, 'index'])->name('captain.trips');
        // The far end of a centres captain's line, fixed once from the console.
        Route::post('/captain/pair', [CaptainTripController::class, 'setPair'])->name('captain.pair');
        Route::post('/captain/queue/{station:slug}/join', [CaptainTripController::class, 'joinQueue'])->name('captain.queue.join');
        Route::post('/captain/queue/entry/{entry}/leave', [CaptainTripController::class, 'leaveQueue'])->whereNumber('entry')->name('captain.queue.leave');
        Route::post('/captain/queue/{station:slug}/claim', [CaptainTripController::class, 'claimTurn'])->name('captain.queue.claim');
        Route::post('/captain/trips/open', [CaptainTripController::class, 'openTrip'])->name('captain.trips.open');
        Route::post('/captain/trips/{trip}/depart', [CaptainTripController::class, 'depart'])->whereNumber('trip')->name('captain.trips.depart');
        Route::post('/captain/trips/{trip}/arrive', [CaptainTripController::class, 'arrive'])->whereNumber('trip')->name('captain.trips.arrive');
        Route::post('/captain/trips/{trip}/cancel', [CaptainTripController::class, 'cancel'])->whereNumber('trip')->name('captain.trips.cancel');
        Route::post('/captain/trips/{trip}/location', [CaptainTripController::class, 'location'])
            ->whereNumber('trip')->middleware('throttle:120,1,captain.location')->name('captain.trips.location');
        Route::get('/captain/trips/{trip}/passengers', [CaptainTripController::class, 'passengers'])
            ->whereNumber('trip')->middleware('throttle:120,1,captain.passengers')->name('captain.trips.passengers');
        // Riders the captain loads at the stand himself: they never booked on the site.
        Route::post('/captain/trips/{trip}/passengers', [CaptainTripController::class, 'addPassenger'])
            ->whereNumber('trip')->name('captain.trips.passenger.add');
        Route::post('/captain/passengers/{booking}/remove', [CaptainTripController::class, 'removePassenger'])
            ->whereNumber('booking')->name('captain.trips.passenger.remove');
        Route::post('/captain/bookings/{booking}/board', [CaptainTripController::class, 'board'])->whereNumber('booking')->name('captain.board');
        Route::post('/captain/trips/{trip}/scan', [CaptainTripController::class, 'scan'])->whereNumber('trip')->name('captain.scan');
    });

    // The vehicle page is for every captain: a scooter in the city, a microbus at the station.
    Route::middleware(['role:captain'])->group(function () {

        Route::get('/captain/vehicle', [CaptainProfileController::class, 'show'])->name('captain.vehicle');
        Route::post('/captain/vehicle', [CaptainProfileController::class, 'save'])->name('captain.vehicle.save');
        Route::post('/captain/vehicle/photos/{side}', [CaptainProfileController::class, 'upload'])->name('captain.vehicle.photo');
    });

    Route::middleware(['role:admin'])->prefix('admin')->group(function () {
        Route::get('/intercity', [IntercityAdminController::class, 'index'])->name('admin.intercity');
        Route::post('/intercity/settings', [IntercityAdminController::class, 'settings'])->name('admin.intercity.settings');
        Route::post('/intercity/routes/{route}', [IntercityAdminController::class, 'updateRoute'])->whereNumber('route')->name('admin.intercity.route');
        Route::post('/intercity/stations', [IntercityAdminController::class, 'storeStation'])->name('admin.intercity.station');
        Route::post('/intercity/trips/{trip}/cancel', [IntercityAdminController::class, 'cancelTrip'])->whereNumber('trip')->name('admin.intercity.cancel');
    });
});

require __DIR__.'/auth.php';

