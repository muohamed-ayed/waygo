<?php


use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RideController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class);

Route::view('/terms', 'pages.terms')->name('terms');
Route::view('/privacy', 'pages.privacy')->name('privacy');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::redirect('/dashboard', '/rides')->name('dashboard');
    Route::redirect('/admin/dashboard', '/rides')->name('admin.dashboard');

    // Rides
    Route::get('/rides', [RideController::class, 'index'])->name('rides.index');
    Route::post('/rides', [RideController::class, 'store'])->name('rides.store');
    Route::post('/rides/route-estimate', [RideController::class, 'routeEstimate'])->middleware('throttle:40,1')->name('rides.route');
    Route::patch('/rides/{ride}/status', [RideController::class, 'updateStatus'])->name('rides.status');
    Route::patch('/rides/{ride}/stage', [RideController::class, 'updateStage'])->name('rides.stage');
    Route::get('/rides/{ride}/tracking', [RideController::class, 'tracking'])->middleware('throttle:60,1')->name('rides.tracking');
    Route::get('/rides/{ride}/route', [RideController::class, 'routeLeg'])->middleware('throttle:30,1')->name('rides.leg');
    Route::post('/rides/{ride}/rating', [RideController::class, 'rate'])->name('rides.rating');

    // Captain
    Route::post('/driver/location', [RideController::class, 'updateDriverLocation'])->middleware('throttle:90,1')->name('driver.location');
    Route::patch('/driver/online', [RideController::class, 'setDriverOnline'])->name('driver.online');
    Route::get('/driver/requests', [RideController::class, 'driverFeed'])->middleware('throttle:60,1')->name('driver.feed');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->middleware('throttle:60,1')->name('notifications.index');
    Route::post('/notifications/read', [NotificationController::class, 'markRead'])->name('notifications.read');

    // Account
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::view('/settings', 'pages.settings')->name('settings');
    Route::get('/wallet', [RideController::class, 'wallet'])->name('wallet');
    // Admin
    Route::put('/admin/pricing', [RideController::class, 'updatePricing'])->name('admin.pricing.update');
    Route::get('/admin/fleet-locations', [RideController::class, 'fleetLocations'])->name('admin.fleet');
    Route::get('/admin/snapshot', [RideController::class, 'opsSnapshot'])->middleware('throttle:60,1')->name('admin.snapshot');
    Route::get('/admin/zones', [RideController::class, 'zones'])->name('admin.zones');
    Route::post('/admin/drivers/{id}/approve', [RideController::class, 'approveDriver'])->name('admin.drivers.approve');
    Route::post('/admin/drivers/{id}/reject', [RideController::class, 'rejectDriver'])->name('admin.drivers.reject');
    Route::get('/admin/drivers/{driver}/documents/{side}', [RideController::class, 'driverDocument'])->name('admin.drivers.documents');
});

require __DIR__.'/auth.php';
