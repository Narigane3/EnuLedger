<?php

use App\Http\Controllers\Admin\CatalogAdminController;
use App\Http\Controllers\Admin\ReferenceController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Catalog\CatalogCompareController;
use App\Http\Controllers\Catalog\CatalogController;
use App\Http\Controllers\Catalog\CatalogImageController;
use App\Http\Controllers\Catalog\GameSetController;
use App\Http\Controllers\Characters\CharacterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Economy\EconomyController;
use App\Http\Controllers\Import\CharacterExportController;
use App\Http\Controllers\Import\SetExportController;
use App\Http\Controllers\Import\StuffImportController;
use App\Http\Controllers\Production\ProductionCompareController;
use App\Http\Controllers\Production\ProductionController;
use App\Http\Controllers\Production\ProductionPlanController;
use App\Http\Controllers\Production\RecipeController;
use App\Http\Controllers\Purchases\PurchasePlanController;
use App\Http\Controllers\Sets\EquipmentSetController;
use App\Http\Controllers\Sets\EquipmentSetDuplicateController;
use App\Http\Controllers\Sets\SetCatalogItemController;
use App\Http\Controllers\Sets\SetCompareController;
use App\Http\Controllers\Sets\SetGameSetController;
use App\Http\Controllers\Sets\SetItemController;
use App\Http\Controllers\Sets\SetItemHistoryController;
use App\Http\Controllers\Sets\SetItemTransferController;
use App\Http\Controllers\Sets\SetStatsController;
use App\Http\Controllers\Trading\TradingController;
use App\Http\Controllers\Trash\TrashController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('purchases', PurchasePlanController::class)->name('purchases.index');

    Route::resource('characters', CharacterController::class);

    Route::get('catalog', [CatalogController::class, 'index'])->name('catalog.index');
    Route::get('catalog/sets', [CatalogController::class, 'sets'])->name('catalog.sets');
    Route::get('catalog/compare', CatalogCompareController::class)->name('catalog.compare');
    Route::get('catalog/panoplies/{gameSet}', [GameSetController::class, 'show'])->whereNumber('gameSet')->name('catalog.game-sets.show');
    Route::get('catalog/{catalogItem}', [CatalogController::class, 'show'])->whereNumber('catalogItem')->name('catalog.show');
    Route::get('catalog/{catalogItem}/image', CatalogImageController::class)->whereNumber('catalogItem')->name('catalog.image');

    Route::get('characters/{character}/import', [StuffImportController::class, 'create'])->name('characters.import.create');
    Route::post('characters/{character}/import/preview', [StuffImportController::class, 'preview'])->name('characters.import.preview');
    Route::post('characters/{character}/import', [StuffImportController::class, 'store'])->name('characters.import.store');
    Route::get('characters/{character}/export', CharacterExportController::class)->name('characters.export');
    Route::get('sets/{equipmentSet}/export', SetExportController::class)->name('sets.export');

    Route::get('economy', [EconomyController::class, 'overview'])->name('economy.overview');
    Route::get('economy/rankings', [EconomyController::class, 'rankings'])->name('economy.rankings');

    Route::prefix('production')->name('production.')->group(function () {
        Route::get('/', [ProductionController::class, 'index'])->name('index');
        Route::get('recipes', [RecipeController::class, 'index'])->name('recipes.index');
        Route::get('compare/{catalogItem}', ProductionCompareController::class)->whereNumber('catalogItem')->name('compare');
        Route::post('plans', [ProductionPlanController::class, 'store'])->name('plans.store');
        Route::get('plans/{plan}', [ProductionPlanController::class, 'show'])->whereNumber('plan')->name('plans.show');
        Route::patch('plans/{plan}', [ProductionPlanController::class, 'update'])->whereNumber('plan')->name('plans.update');
        Route::patch('plans/{plan}/lines/{line}', [ProductionPlanController::class, 'updateLine'])->whereNumber(['plan', 'line'])->name('plans.lines.update');
        Route::post('plans/{plan}/complete', [ProductionPlanController::class, 'complete'])->whereNumber('plan')->name('plans.complete');
        Route::delete('plans/{plan}', [ProductionPlanController::class, 'destroy'])->whereNumber('plan')->name('plans.destroy');
    });

    Route::prefix('trading')->name('trading.')->group(function () {
        Route::get('/', [TradingController::class, 'index'])->name('index');
        Route::get('item-search', [TradingController::class, 'itemSearch'])->name('item-search');
        Route::post('purchases', [TradingController::class, 'purchase'])->name('purchases.store');
        Route::post('prices', [TradingController::class, 'observe'])->name('prices.store');
        Route::post('orders', [TradingController::class, 'list'])->name('orders.store');
        Route::patch('orders/{order}/relist', [TradingController::class, 'relist'])->whereNumber('order')->name('orders.relist');
        Route::post('orders/{order}/sell', [TradingController::class, 'sell'])->whereNumber('order')->name('orders.sell');
        Route::post('orders/{order}/withdraw', [TradingController::class, 'withdraw'])->whereNumber('order')->name('orders.withdraw');
        Route::get('items/{itemKey}', [TradingController::class, 'history'])->where('itemKey', '[a-z]:[^/]+')->name('items.history');
    });

    Route::get('trash', [TrashController::class, 'index'])->name('trash.index');
    Route::post('trash/characters/{id}/restore', [TrashController::class, 'restoreCharacter'])->whereNumber('id')->name('trash.characters.restore');
    Route::post('trash/sets/{id}/restore', [TrashController::class, 'restoreSet'])->whereNumber('id')->name('trash.sets.restore');

    // Administration: the admin role is checked by the `role:admin` middleware (spatie/laravel-permission).
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::patch('users/{user}/role', [UserController::class, 'updateRole'])->name('users.role.update');
        Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        Route::get('referentials', [ReferenceController::class, 'index'])->name('referentials.index');
        Route::post('referentials/{type}', [ReferenceController::class, 'store'])->whereIn('type', ['classes', 'servers', 'slots'])->name('referentials.store');
        Route::patch('referentials/{type}/{id}', [ReferenceController::class, 'update'])->whereIn('type', ['classes', 'servers', 'slots'])->whereNumber('id')->name('referentials.update');
        Route::delete('referentials/{type}/{id}', [ReferenceController::class, 'destroy'])->whereIn('type', ['classes', 'servers', 'slots'])->whereNumber('id')->name('referentials.destroy');

        Route::get('catalog', [CatalogAdminController::class, 'index'])->name('catalog.index');
        Route::post('catalog/sync', [CatalogAdminController::class, 'sync'])->name('catalog.sync');
    });

    Route::post('characters/{character}/sets', [EquipmentSetController::class, 'store'])->name('characters.sets.store');
    Route::get('sets/compare', SetCompareController::class)->name('sets.compare');
    Route::get('sets/{equipmentSet}', [EquipmentSetController::class, 'show'])->name('sets.show');
    Route::get('sets/{equipmentSet}/stats', [SetStatsController::class, 'show'])->name('sets.stats.show');
    Route::patch('sets/{equipmentSet}/stats-settings', [SetStatsController::class, 'updateSettings'])->name('sets.stats-settings.update');
    Route::put('sets/{equipmentSet}/characteristics', [SetStatsController::class, 'updateCharacteristics'])->name('sets.characteristics.update');
    Route::patch('sets/{equipmentSet}', [EquipmentSetController::class, 'update'])->name('sets.update');
    Route::delete('sets/{equipmentSet}', [EquipmentSetController::class, 'destroy'])->name('sets.destroy');
    Route::post('sets/{equipmentSet}/duplicate', EquipmentSetDuplicateController::class)->name('sets.duplicate');

    Route::post('sets/{equipmentSet}/items', [SetItemController::class, 'store'])->name('sets.items.store');
    Route::post('sets/{equipmentSet}/catalog-items', [SetCatalogItemController::class, 'store'])->name('sets.catalog-items.store');
    Route::post('sets/{equipmentSet}/game-sets', [SetGameSetController::class, 'store'])->name('sets.game-sets.store');
    Route::patch('items/{setItem}', [SetItemController::class, 'update'])->name('items.update');
    Route::post('items/{setItem}/clear', [SetItemController::class, 'clear'])->name('items.clear');
    Route::delete('items/{setItem}', [SetItemController::class, 'destroy'])->name('items.destroy');
    Route::post('items/{setItem}/transfer', SetItemTransferController::class)->name('items.transfer');
    Route::get('items/{setItem}/history', SetItemHistoryController::class)->name('items.history');
});

require __DIR__.'/settings.php';
