<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

use App\Http\Controllers\Church\ChurchDashboardController;
use App\Http\Controllers\PrayerMtn\PrayerMtnDashboardController;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/journal-entries', [DashboardController::class, 'storeEntry'])->name('journal-entries.store');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/church', [ChurchDashboardController::class, 'index'])->name('church.index');
    Route::post('/church/members', [ChurchDashboardController::class, 'storeMember'])->name('church.members.store');
    Route::post('/church/givings', [ChurchDashboardController::class, 'storeGiving'])->name('church.givings.store');

    Route::get('/prayer-mountain', [PrayerMtnDashboardController::class, 'index'])->name('prayer-mtn.index');
    Route::post('/prayer-mountain/facilities', [PrayerMtnDashboardController::class, 'storeFacility'])->name('prayer-mtn.facilities.store');
    Route::post('/prayer-mountain/bookings', [PrayerMtnDashboardController::class, 'storeBooking'])->name('prayer-mtn.bookings.store');
    Route::post('/prayer-mountain/payments', [PrayerMtnDashboardController::class, 'storePayment'])->name('prayer-mtn.payments.store');


});

require __DIR__.'/auth.php';
