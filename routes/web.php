<?php

use App\Http\Controllers\App\AccessLogController;
use App\Http\Controllers\App\AppointmentController;
use App\Http\Controllers\App\AppointmentStatusController;
use App\Http\Controllers\App\DashboardController;
use App\Http\Controllers\App\PatientController;
use App\Http\Controllers\App\VisitNoteController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ClinicPageController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// Each clinic's public website and online booking. The {clinic} slug sets the tenant.
Route::prefix('c/{clinic}')->group(function () {
    Route::get('/', [ClinicPageController::class, 'show'])->name('clinic.show');
    Route::get('/book', [BookingController::class, 'create'])->name('booking.create');
    Route::post('/book', [BookingController::class, 'store'])->middleware('throttle:booking')->name('booking.store');
    // Patients manage their booking through a signed link (no account needed).
    Route::get('/appointments/{appointment}', [BookingController::class, 'show'])->middleware('signed')->name('booking.show');
    Route::delete('/appointments/{appointment}', [BookingController::class, 'destroy'])->middleware('signed')->name('booking.destroy');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');
    Route::post('/login/demo', [LoginController::class, 'demo'])->middleware('throttle:login')->name('login.demo');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// Staff app: the logged-in user's clinic is the tenant.
Route::middleware('auth')->prefix('app')->name('app.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('/appointments', [AppointmentController::class, 'index'])->name('appointments.index');
    Route::get('/appointments/create', [AppointmentController::class, 'create'])->name('appointments.create');
    Route::post('/appointments', [AppointmentController::class, 'store'])->name('appointments.store');
    Route::patch('/appointments/{appointment}/status', AppointmentStatusController::class)->name('appointments.status');
    Route::get('/appointments/{appointment}/visit-note', [VisitNoteController::class, 'edit'])->name('visit-notes.edit');
    Route::put('/appointments/{appointment}/visit-note', [VisitNoteController::class, 'update'])->name('visit-notes.update');

    Route::get('/patients', [PatientController::class, 'index'])->name('patients.index');
    Route::get('/patients/{patient}', [PatientController::class, 'show'])->name('patients.show');

    Route::get('/access-log', AccessLogController::class)->middleware('can:view-access-log')->name('access-log');
});
