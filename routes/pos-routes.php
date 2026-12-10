<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PosController;

Route::prefix('pos')->name('pos.')->middleware('section:pos')->group(function () {
    Route::get('/', [PosController::class, 'index'])->name('index');
    Route::get('/reports', [PosController::class, 'reportsIndex'])->name('reports');
    Route::get('/orders', [PosController::class, 'ordersIndex'])->name('orders.index');
    Route::get('/orders/history', [PosController::class, 'ordersIndex'])->name('orders.history');
    Route::get('/restaurant-report', [PosController::class, 'foodSettlementIndex'])->name('restaurant-report');
    Route::post('/restaurant-report/{order}/transfer-to-room', [PosController::class, 'transferFoodBillToRoom'])->name('restaurant-report.transfer-to-room');
    Route::post('/restaurant-report/{order}/transfer-to-rf', [PosController::class, 'transferFoodBillToRf'])->name('restaurant-report.transfer-to-rf');
    Route::post('/orders', [PosController::class, 'storeOrder'])->name('orders.store');
    Route::get('/orders/{order}', [PosController::class, 'getOrderDetails'])->name('orders.show');
    Route::post('/orders/{order}/status', [PosController::class, 'updateOrderStatus'])->name('orders.status');
    Route::post('/orders/{order}/guest-details', [PosController::class, 'updateOrderGuestDetails'])->name('orders.update-guest');
    Route::post('/orders/{order}/items/{item}/cancel', [PosController::class, 'cancelKotItem'])->name('orders.items.cancel');
    Route::post('/orders/{order}/cancel-item', [PosController::class, 'cancelKotItem'])->name('orders.items.cancel-post');
    Route::post('/orders/{order}/update-items', [PosController::class, 'updateKotItems'])->name('orders.items.update');
    Route::post('/orders/{order}/delete-kot', [PosController::class, 'deleteKot'])->name('orders.kot.delete');

    // Table management from POS
    Route::get('/tables', [PosController::class, 'getTablesList'])->name('tables.index');
    Route::get('/tables/{table}/session', [PosController::class, 'getTableSession'])->name('tables.session');
    Route::post('/tables/{table}/settle', [PosController::class, 'settleTableBill'])->name('tables.settle');
    Route::post('/tables/{table}/status', [PosController::class, 'updateTableStatus'])->name('tables.status');
    Route::post('/tables/{table}/shift', [PosController::class, 'shiftTable'])->name('tables.shift');

    // Room KOT sessions & RMF Bill generation
    Route::get('/rooms/{room}/session', [PosController::class, 'getRoomSession'])->name('rooms.session');
    Route::post('/rooms/{room}/settle', [PosController::class, 'settleRoomBill'])->name('rooms.settle');

    // Takeaway / Walk-in KOT sessions & Bill generation / Settlement
    Route::get('/takeaway/{sessionKey}/session', [PosController::class, 'getTakeawaySession'])->name('takeaway.session');
    Route::post('/takeaway/{sessionKey}/settle', [PosController::class, 'settleTakeawayBill'])->name('takeaway.settle');

    // Menu catalog management
    Route::post('/items', [PosController::class, 'storeItem'])->name('items.store');
    Route::put('/items/{item}', [PosController::class, 'updateItem'])->name('items.update');
    Route::delete('/items/{item}', [PosController::class, 'deleteItem'])->name('items.destroy');

    // QZ Tray X.509 Certificate & RSA-SHA512 Signing (eliminates recurring untrusted/anonymous popups)
    Route::get('/qz/certificate', [PosController::class, 'qzCertificate'])->name('qz.certificate');
    Route::post('/qz/sign', [PosController::class, 'qzSign'])->name('qz.sign');
});
