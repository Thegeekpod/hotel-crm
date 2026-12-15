<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BanquetController;

Route::prefix('banquet')->name('banquet.')->middleware('section:banquet')->group(function () {
    Route::get('/', [BanquetController::class, 'index'])->name('index');

    // Dedicated Create & View Pages + Payments
    Route::get('/hall-bookings/create', [BanquetController::class, 'createHallBooking'])->name('hall-bookings.create');
    Route::post('/hall-bookings', [BanquetController::class, 'storeHallBooking'])->name('hall-bookings.store');
    Route::get('/hall-bookings/{booking}', [BanquetController::class, 'showHallBooking'])->name('hall-bookings.show');
    Route::post('/hall-bookings/{booking}/payments', [BanquetController::class, 'storePayment'])->name('hall-bookings.payments.store');
    Route::get('/hall-bookings/{booking}/menu', [BanquetController::class, 'menuBuilder'])->name('hall-bookings.menu');
    Route::post('/hall-bookings/{booking}/menu-items', [BanquetController::class, 'addMenuItems'])->name('hall-bookings.menu.store');
    Route::put('/hall-bookings/{booking}/menu-items/{menuItem}', [BanquetController::class, 'updateMenuItemQty'])->name('hall-bookings.menu.update');
    Route::delete('/hall-bookings/{booking}/menu-items/{menuItem}', [BanquetController::class, 'removeMenuItem'])->name('hall-bookings.menu.destroy');
    Route::post('/hall-bookings/{booking}/discount', [BanquetController::class, 'applyDiscount'])->name('hall-bookings.discount');
    Route::post('/hall-bookings/{booking}/checkout', [BanquetController::class, 'checkoutHallBooking'])->name('hall-bookings.checkout');

    // Legacy / Room Service Orders compatibility
    Route::post('/room-orders', [BanquetController::class, 'storeRoomOrder'])->name('room-orders.store');
    Route::get('/room-orders/{order}', [BanquetController::class, 'getOrderDetails'])->name('room-orders.show');
    Route::post('/room-orders/{order}/status', [BanquetController::class, 'updateOrderStatus'])->name('room-orders.status');
    Route::post('/bookings', [BanquetController::class, 'storeBanquetBooking'])->name('bookings.store');
    Route::get('/bookings/{booking}/function-sheet', [BanquetController::class, 'getFunctionSheet'])->name('bookings.function-sheet');
});
