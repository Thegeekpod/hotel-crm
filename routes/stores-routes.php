<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\StoreController;

Route::prefix('stores')->name('stores.')->middleware('section:stores')->group(function () {
    Route::get('/', [StoreController::class, 'index'])->name('index');

    // Menu Category Pages & CRUD
    Route::get('/categories/create', [StoreController::class, 'createCategoryPage'])->name('categories.create');
    Route::get('/categories/{category}/edit', [StoreController::class, 'editCategoryPage'])->name('categories.edit');
    Route::post('/categories', [StoreController::class, 'storeCategory'])->name('categories.store');
    Route::put('/categories/{category}', [StoreController::class, 'updateCategory'])->name('categories.update');
    Route::delete('/categories/{category}', [StoreController::class, 'deleteCategory'])->name('categories.destroy');

    // Food Dishes & Recipe Pages & CRUD
    Route::get('/food-items/create', [StoreController::class, 'createItemPage'])->name('items.create');
    Route::get('/food-items/{item}/edit', [StoreController::class, 'editItemPage'])->name('items.edit');
    Route::post('/items', [StoreController::class, 'storeItem'])->name('items.store');
    Route::get('/items/{item}', [StoreController::class, 'getItemDetails'])->name('items.show');
    Route::put('/items/{item}', [StoreController::class, 'updateItem'])->name('items.update');
    Route::delete('/items/{item}', [StoreController::class, 'deleteItem'])->name('items.destroy');

    // Raw Materials & Inward Stock Pages & Actions
    Route::get('/raw-materials', [StoreController::class, 'rawMaterialsIndex'])->name('raw.index');
    Route::get('/raw-materials/create', [StoreController::class, 'createRawMaterialPage'])->name('raw.create');
    Route::post('/raw-materials', [StoreController::class, 'storeRawMaterial'])->name('raw.store');
    Route::get('/raw-materials/{rawMaterial}/edit', [StoreController::class, 'editRawMaterialPage'])->name('raw.edit');
    Route::put('/raw-materials/{rawMaterial}', [StoreController::class, 'updateRawMaterial'])->name('raw.update');
    Route::delete('/raw-materials/{rawMaterial}', [StoreController::class, 'deleteRawMaterial'])->name('raw.destroy');
    Route::get('/inward', [StoreController::class, 'inwardPage'])->name('inward.page');
    Route::post('/inward', [StoreController::class, 'inwardStock'])->name('inward');
    Route::post('/issue', [StoreController::class, 'issueStock'])->name('issue');
});
