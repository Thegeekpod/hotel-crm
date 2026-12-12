<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FrontOffice\DashboardController;
use App\Http\Controllers\FrontOffice\ArrivalController;
use App\Http\Controllers\FrontOffice\InhouseController;
use App\Http\Controllers\FrontOffice\GuestController;
use App\Http\Controllers\FrontOffice\FolioController;
use App\Http\Controllers\FrontOffice\CheckoutController;
use App\Http\Controllers\FrontOffice\NightAuditController;
use App\Http\Controllers\FrontOffice\HousekeepingController;
use App\Http\Controllers\FrontOffice\ServiceController;

// Front Office Module Routes (Arrivals, Guest CRM, In-House, Reservations)
Route::prefix('front-office')->name('frontoffice.')->middleware('section:frontoffice')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('index');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/fdesk', [DashboardController::class, 'index'])->name('fdesk');
    Route::get('/dashboard-drilldown', [DashboardController::class, 'getDrilldownData'])->name('dashboard.drilldown');
    Route::get('/directory', [DashboardController::class, 'directoryPage'])->name('directory');

    Route::get('/arrivals', [ArrivalController::class, 'index'])->name('arrivals');
    Route::get('/arrivals/create', [ArrivalController::class, 'createPage'])->name('arrivals.create');
    Route::get('/checkin', [DashboardController::class, 'checkinPage'])->name('checkin.create');
    Route::get('/arrivals/{id}/view', [ArrivalController::class, 'viewPage'])->name('arrivals.view');
    Route::post('/arrivals/{id}/status', [ArrivalController::class, 'updateStatus'])->name('arrivals.update-status');
    Route::post('/arrivals/{id}/dates', [ArrivalController::class, 'updateArrivalDates'])->name('arrivals.update-dates');
    Route::get('/arrivals/{id}/details', [ArrivalController::class, 'getDetails'])->name('arrivals.details');
    Route::get('/arrivals/{id}/available-rooms', [ArrivalController::class, 'getAvailableRooms'])->name('arrivals.available-rooms');
    Route::get('/arrivals/{id}/assign-room', [ArrivalController::class, 'assignRoomPage'])->name('arrivals.assign-room.page');
    Route::post('/arrivals/{id}/assign-room', [ArrivalController::class, 'assignRoom'])->name('arrivals.assign-room');
    Route::post('/arrivals/{id}/checkin-guest', [ArrivalController::class, 'checkInSingleGuest'])->name('arrivals.checkin-guest');
    Route::post('/arrivals/{id}/advance', [ArrivalController::class, 'recordAdvance'])->name('arrivals.advance');
    Route::get('/guest', [GuestController::class, 'index'])->name('guest');
    Route::get('/guest-crm', [GuestController::class, 'index'])->name('guest-crm');
    Route::get('/guest/{id}/view', [GuestController::class, 'viewPage'])->name('guest.view');
    Route::get('/guest/{id}/edit', [GuestController::class, 'editPage'])->name('guest.edit');
    Route::get('/guest/{id}/details', [GuestController::class, 'getDetails'])->name('guest.details');
    Route::get('/guest/{id}/history', [GuestController::class, 'stayHistory'])->name('guest.history');
    Route::post('/guest/{id}/update', [GuestController::class, 'update'])->name('guest.update');
    Route::put('/guest/{id}', [GuestController::class, 'update'])->name('guest.update-put');
    Route::post('/guest/{id}/status', [GuestController::class, 'updateStatus'])->name('guest.update-status');
    Route::post('/guest/{id}/settle', [GuestController::class, 'settle'])->name('guest.settle');
    Route::post('/guest/{id}/checkout', [GuestController::class, 'checkout'])->name('guest.checkout');

    // Folio Management (Booking table, dossier details, settlement & checkout)
    Route::get('/bills', [FolioController::class, 'allBills'])->name('bills');
    Route::get('/folio', [FolioController::class, 'index'])->name('folio');
    Route::get('/folio/{id}/view', [FolioController::class, 'viewPage'])->name('folio.view');
    Route::get('/folio/{id}/settle', [FolioController::class, 'viewPage'])->name('folio.settle-page');
    Route::get('/folio/{id}/swipe', [FolioController::class, 'swipePage'])->name('folio.swipe');
    Route::get('/folio/{id}/extend-stay', [FolioController::class, 'extendStayPage'])->name('folio.extend-stay');
    Route::get('/folio/{id}/details', [FolioController::class, 'getDetails'])->name('folio.details');
    Route::post('/folio/{id}/generate-bill', [FolioController::class, 'generateBill'])->name('folio.generate-bill');
    Route::post('/folio/{id}/settle', [FolioController::class, 'settle'])->name('folio.settle');
    Route::post('/folio/{id}/attach-food-bill', [FolioController::class, 'attachFoodBill'])->name('folio.attach-food-bill');
    Route::post('/folio/{id}/checkout', [FolioController::class, 'checkout'])->name('folio.checkout');
    Route::post('/folio/early-checkout-guest/{bookingId}', [FolioController::class, 'earlyCheckoutGuest'])->name('folio.early-checkout-guest');
    Route::get('/room-swipe/available-rooms', [FolioController::class, 'getSwipeInfo'])->name('room-swipe.available');
    Route::get('/room-swipe/available', [FolioController::class, 'getSwipeInfo'])->name('room-swipe.available-rooms');
    Route::post('/room-swipe', [FolioController::class, 'processRoomSwipe'])->name('room-swipe.process');
    Route::get('/extend-stay/info', [FolioController::class, 'getExtendStayInfo'])->name('extend-stay.info');
    Route::get('/extend-stay/check', [FolioController::class, 'checkExtendStayAvailability'])->name('extend-stay.check');
    Route::post('/extend-stay/process', [FolioController::class, 'processExtendStay'])->name('extend-stay.process');

    // Checkout Management
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
    Route::get('/checkout/direct', [CheckoutController::class, 'directPage'])->name('checkout.direct');
    Route::get('/checkout/print-report', [CheckoutController::class, 'printReport'])->name('checkout.print');
    Route::get('/checkout/lookup', [CheckoutController::class, 'lookupBooking'])->name('checkout.lookup');
    Route::get('/checkout/{id}/details', [CheckoutController::class, 'getDetails'])->name('checkout.details');
    Route::post('/checkout/{id}/settle', [CheckoutController::class, 'settle'])->name('checkout.settle');
    Route::post('/checkout/{id}/checkout', [CheckoutController::class, 'checkout'])->name('checkout.checkout');
    Route::post('/checkout/early-checkout-guest/{bookingId}', [CheckoutController::class, 'earlyCheckoutGuest'])->name('checkout.early-checkout-guest');

    // Night Audit Management
    Route::get('/nightaudit', [NightAuditController::class, 'index'])->name('nightaudit');
    Route::get('/night-audit', [NightAuditController::class, 'index'])->name('night-audit');
    Route::get('/night-audit/complete', function() { return redirect()->route('frontoffice.nightaudit'); });
    Route::post('/night-audit/complete', [NightAuditController::class, 'complete'])->name('night-audit.complete');
    Route::get('/night-audit/booking/{id}', [NightAuditController::class, 'bookingView'])->name('nightaudit.booking-view');
    Route::get('/night-audit/{id}/report', [NightAuditController::class, 'getReport'])->name('night-audit.report');

    // Housekeeping Management
    Route::get('/housekeeping', [HousekeepingController::class, 'index'])->name('housekeeping');
    Route::post('/housekeeping/update-status', [HousekeepingController::class, 'updateStatus'])->name('housekeeping.update-status');
    Route::post('/housekeeping/bulk-update', [HousekeepingController::class, 'bulkUpdate'])->name('housekeeping.bulk-update');
    Route::get('/housekeeping/{id}/history', [HousekeepingController::class, 'getRoomHistory'])->name('housekeeping.history');

    // Extra Services & In-Room Dining Orders
    Route::prefix('services')->name('services.')->group(function () {
        Route::get('/', [ServiceController::class, 'index'])->name('index');
        Route::post('/orders', [ServiceController::class, 'storeOrder'])->name('orders.store');
        Route::get('/orders/{order}', [ServiceController::class, 'getOrderDetails'])->name('orders.show');
        Route::post('/orders/{order}/status', [ServiceController::class, 'updateOrderStatus'])->name('orders.status');
    });

    Route::get('/reserve', [DashboardController::class, 'reserve'])->name('reserve');
    
    // Dynamic Reservation, Check-in & Room Status Endpoints
    Route::post('/reserve', [DashboardController::class, 'storeReservation'])->name('reserve.store');
    Route::get('/next-reserve-id', [DashboardController::class, 'getNextReserveId'])->name('reserve.next-id');
    Route::get('/search-guest', [DashboardController::class, 'searchGuest'])->name('guest.search');
    Route::get('/lookup-privilege', [DashboardController::class, 'lookupPrivilege'])->name('reserve.lookup-privilege');
    Route::get('/check-room-availability', [DashboardController::class, 'checkRoomAvailability'])->name('room.check-availability');
    Route::post('/room/update-status', [DashboardController::class, 'updateRoomStatus'])->name('room.update-status');
    Route::post('/room/add-guest', [DashboardController::class, 'addGuestToOccupiedRoom'])->name('room.add-guest');
    Route::post('/room/update-tariff', [DashboardController::class, 'updateOccupiedRoomTariff'])->name('room.update-tariff');

    // Guest Mobile Upload Sessions & QR code generation (5-minute security limit)
    Route::post('/guest-upload/init', [\App\Http\Controllers\FrontOffice\GuestUploadController::class, 'initSession'])->name('guest-upload.init');
    Route::get('/guest-upload/status/{token}', [\App\Http\Controllers\FrontOffice\GuestUploadController::class, 'checkStatus'])->name('guest-upload.status');
    Route::post('/guest-upload/sync/{token}', [\App\Http\Controllers\FrontOffice\GuestUploadController::class, 'syncSession'])->name('guest-upload.sync');
});


