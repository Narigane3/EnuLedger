<?php

use App\Http\Controllers\Characters\CharacterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Sets\EquipmentSetController;
use App\Http\Controllers\Sets\EquipmentSetDuplicateController;
use App\Http\Controllers\Sets\SetItemController;
use App\Http\Controllers\Sets\SetItemHistoryController;
use App\Http\Controllers\Sets\SetItemTransferController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::resource('characters', CharacterController::class);

    Route::post('characters/{character}/sets', [EquipmentSetController::class, 'store'])->name('characters.sets.store');
    Route::get('sets/{equipmentSet}', [EquipmentSetController::class, 'show'])->name('sets.show');
    Route::patch('sets/{equipmentSet}', [EquipmentSetController::class, 'update'])->name('sets.update');
    Route::delete('sets/{equipmentSet}', [EquipmentSetController::class, 'destroy'])->name('sets.destroy');
    Route::post('sets/{equipmentSet}/duplicate', EquipmentSetDuplicateController::class)->name('sets.duplicate');

    Route::post('sets/{equipmentSet}/items', [SetItemController::class, 'store'])->name('sets.items.store');
    Route::patch('items/{setItem}', [SetItemController::class, 'update'])->name('items.update');
    Route::delete('items/{setItem}', [SetItemController::class, 'destroy'])->name('items.destroy');
    Route::post('items/{setItem}/transfer', SetItemTransferController::class)->name('items.transfer');
    Route::get('items/{setItem}/history', SetItemHistoryController::class)->name('items.history');
});

require __DIR__.'/settings.php';
