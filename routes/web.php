<?php

use App\Http\Controllers\Characters\CharacterController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    Route::resource('characters', CharacterController::class);
});

require __DIR__.'/settings.php';
