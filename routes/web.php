<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReferenceController;
use App\Http\Controllers\TripController;
use App\Http\Controllers\TripWeatherController;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', DashboardController::class)->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::resource('trips', TripController::class);
    Route::get('/trips/{trip}/cover', [TripController::class, 'cover'])->name('trips.cover');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

Route::middleware('auth')->group(function () {
    Route::post('/trips/{trip}/activities', [ActivityController::class, 'store'])->name('activities.store');
    Route::put('/activities/{activity}', [ActivityController::class, 'update'])->name('activities.update');
    Route::delete('/activities/{activity}', [ActivityController::class, 'destroy'])->name('activities.destroy');
    Route::patch('/activities/{activity}/completion', [ActivityController::class, 'completion'])->name('activities.completion');
    Route::get('/destinations', [ReferenceController::class, 'index'])->name('references.index');
    Route::prefix('admin')->name('admin.')->middleware(EnsureAdmin::class)->group(function () {
        Route::get('/', [ReferenceController::class, 'index'])->name('index');
        Route::post('/destinations', [ReferenceController::class, 'storeDestination'])->name('destinations.store');
        Route::put('/destinations/{destination}', [ReferenceController::class, 'updateDestination'])->name('destinations.update');
        Route::delete('/destinations/{destination}', [ReferenceController::class, 'destroyDestination'])->name('destinations.destroy');
        Route::post('/tags', [ReferenceController::class, 'storeTag'])->name('tags.store');
        Route::put('/tags/{tag}', [ReferenceController::class, 'updateTag'])->name('tags.update');
        Route::delete('/tags/{tag}', [ReferenceController::class, 'destroyTag'])->name('tags.destroy');
    });
});

Route::get('/trips/{trip}/weather', TripWeatherController::class)->middleware(['auth', 'throttle:30,1'])->name('trips.weather');
