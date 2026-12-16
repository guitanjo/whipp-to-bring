<?php

use App\Http\Controllers\EmailOtpController;
use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [EmailOtpController::class, 'create'])->name('login');
    Route::post('login', [EmailOtpController::class, 'sendCode'])
        ->middleware('throttle:email-otp-request')
        ->name('login.store');
    Route::get('login/verify', [EmailOtpController::class, 'showVerify'])->name('login.verify');
    Route::post('login/verify', [EmailOtpController::class, 'verify'])
        ->middleware('throttle:email-otp-verify')
        ->name('login.verify.store');
    Route::redirect('register', '/login')->name('register');
});

Route::post('logout', Logout::class)->middleware('auth')->name('logout');

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
