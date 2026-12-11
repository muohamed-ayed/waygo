<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])
        ->name('register');

    Route::post('register', [RegisteredUserController::class, 'store'])->middleware('throttle:5,1,register');

    /* The entry screen is one screen: the road, one headline, three ways in. The credential form
       lives one tap behind it, at /login/phone. */
    Route::view('login', 'auth.entry')
        ->name('login');
    // Two ways in, both visible from the first screen: a phone number with a code, or an email
    // with a password.
    Route::get('login/phone', [\App\Http\Controllers\Auth\PhoneLoginController::class, 'create'])
        ->name('login.form');
    Route::post('login/phone', [\App\Http\Controllers\Auth\PhoneLoginController::class, 'send'])
        ->middleware('throttle:10,1,login.phone')->name('login.phone.send');
    Route::get('login/phone/code', [\App\Http\Controllers\Auth\PhoneLoginController::class, 'showCode'])
        ->name('login.phone.code');
    Route::post('login/phone/code', [\App\Http\Controllers\Auth\PhoneLoginController::class, 'verify'])
        ->middleware('throttle:15,1,login.phone.verify')->name('login.phone.verify');
    Route::post('login/phone/resend', [\App\Http\Controllers\Auth\PhoneLoginController::class, 'resend'])
        ->middleware('throttle:6,1,login.phone.resend')->name('login.phone.resend');
    Route::get('login/email', [AuthenticatedSessionController::class, 'create'])
        ->name('login.email');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::get('verify-email', EmailVerificationPromptController::class)
        ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
