<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\Utilities\ReservationModeController;
use App\Http\Controllers\Admin\Utilities\RegistrationTypeController;
use App\Http\Controllers\Admin\Utilities\TitleController;
use App\Http\Controllers\Admin\Utilities\NationalityController;
use App\Http\Controllers\Admin\Utilities\IdCardTypeController;
use App\Http\Controllers\Admin\Utilities\PaymentModeController;
use App\Http\Controllers\Admin\Utilities\GstPercentageController;
use App\Http\Controllers\Admin\Utilities\InvoiceConfigController;
use App\Http\Controllers\Admin\Utilities\CompanyController;
use App\Http\Controllers\Admin\Utilities\PrivilegeController;
use App\Http\Controllers\Admin\Utilities\PlanController;
use App\Http\Controllers\Admin\Utilities\TableManageController;
use App\Http\Controllers\Admin\Utilities\RoomCategoryController;
use App\Http\Controllers\Admin\Utilities\FloorController;
use App\Http\Controllers\Admin\Utilities\BeddingConfigController;
use App\Http\Controllers\Admin\Utilities\AmenityController;
use App\Http\Controllers\Admin\Utilities\HousekeepingStateController;
use App\Http\Controllers\Admin\Utilities\OperationalStatusController;
use App\Http\Controllers\Admin\RoomManagementController;
use App\Http\Controllers\Admin\RoomMaintainController;
use App\Http\Controllers\Admin\NightAuditController as AdminNightAuditController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\BanquetHallController;
use App\Http\Controllers\Admin\HotelServiceController;
use App\Http\Controllers\Admin\ServiceCategoryController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('section:admin')->group(function () {
        Route::get('/', function () {
            return redirect()->route('admin.dashboard');
        })->name('index');

        Route::get('/dashboard', function () {
            return redirect()->route('admin.utilities.frontoffice.registration-type.index');
        })->name('dashboard');

        // User & Employee Access Management CRUD
        Route::prefix('users')->name('users.')->group(function () {
            Route::get('/', [UserController::class, 'index'])->name('index');
            Route::post('/', [UserController::class, 'store'])->name('store');
            Route::get('/{user}', [UserController::class, 'show'])->name('show');
            Route::put('/{user}', [UserController::class, 'update'])->name('update');
            Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
            Route::post('/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('toggle-status');
        });

        // Night Audit History Master in Admin
        Route::prefix('nightaudit')->name('nightaudit.')->group(function () {
            Route::get('/', [AdminNightAuditController::class, 'index'])->name('index');
            Route::get('/export', [AdminNightAuditController::class, 'exportExcel'])->name('export');
            Route::get('/{id}/export', [AdminNightAuditController::class, 'exportAuditExcel'])->name('export-single');
            Route::get('/{id}', [AdminNightAuditController::class, 'show'])->name('show');
        });
        Route::get('/night-audit', function () {
            return redirect()->route('admin.nightaudit.index');
        });

        // System Activity Logs (Store, POS & Audit Trail)
        Route::get('/logs', [ActivityLogController::class, 'index'])->name('logs.index');

    // Room Management Core CRUD & Operations
    Route::prefix('room-management')->name('roommanagement.')->group(function () {
        Route::get('/', [RoomManagementController::class, 'index'])->name('index');
        Route::post('/', [RoomManagementController::class, 'store'])->name('store');
        Route::post('/bulk-delete', [RoomManagementController::class, 'bulkDestroy'])->name('bulk-destroy');
        Route::get('/{id}', [RoomManagementController::class, 'show'])->name('show');
        Route::put('/{id}', [RoomManagementController::class, 'update'])->name('update');
        Route::delete('/{id}', [RoomManagementController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/toggle-maintenance', [RoomManagementController::class, 'toggleMaintenance'])->name('toggle-maintenance');
    });

    // Room Maintenance Module CRUD
    Route::prefix('room-maintain')->name('roommaintain.')->group(function () {
        Route::get('/', [RoomMaintainController::class, 'index'])->name('index');
        Route::post('/', [RoomMaintainController::class, 'store'])->name('store');
        Route::post('/bulk-delete', [RoomMaintainController::class, 'bulkDestroy'])->name('bulk-destroy');
        Route::get('/{id}', [RoomMaintainController::class, 'show'])->name('show');
        Route::put('/{id}', [RoomMaintainController::class, 'update'])->name('update');
        Route::delete('/{id}', [RoomMaintainController::class, 'destroy'])->name('destroy');
    });

    // Master Utilities Group
    Route::prefix('utilities')->name('utilities.')->group(function () {
        // Banquet Hall CRUD
        Route::resource('banquet-halls', BanquetHallController::class)->except(['create', 'edit', 'show']);

        // Front Office Utilities
        Route::prefix('front-office')->name('frontoffice.')->group(function () {
            Route::post('registration-type/bulk-delete', [RegistrationTypeController::class, 'bulkDestroy'])->name('registration-type.bulk-destroy');
            Route::resource('registration-type', RegistrationTypeController::class)->except(['create', 'edit', 'show']);

            Route::post('reservation-mode/bulk-delete', [ReservationModeController::class, 'bulkDestroy'])->name('reservation-mode.bulk-destroy');
            Route::resource('reservation-mode', ReservationModeController::class)->except(['create', 'edit', 'show']);

            Route::post('title/bulk-delete', [TitleController::class, 'bulkDestroy'])->name('title.bulk-destroy');
            Route::resource('title', TitleController::class)->except(['create', 'edit', 'show']);

            Route::post('nationality/bulk-delete', [NationalityController::class, 'bulkDestroy'])->name('nationality.bulk-destroy');
            Route::resource('nationality', NationalityController::class)->except(['create', 'edit', 'show']);

            Route::post('idcard-type/bulk-delete', [IdCardTypeController::class, 'bulkDestroy'])->name('idcard-type.bulk-destroy');
            Route::resource('idcard-type', IdCardTypeController::class)->except(['create', 'edit', 'show']);

            Route::post('payment-mode/bulk-delete', [PaymentModeController::class, 'bulkDestroy'])->name('payment-mode.bulk-destroy');
            Route::resource('payment-mode', PaymentModeController::class)->except(['create', 'edit', 'show']);

            Route::post('gst-percentage/default-settings', [GstPercentageController::class, 'updateDefaultSettings'])->name('gst-percentage.update-default-settings');
            Route::post('gst-percentage/bulk-delete', [GstPercentageController::class, 'bulkDestroy'])->name('gst-percentage.bulk-destroy');
            Route::resource('gst-percentage', GstPercentageController::class)->except(['create', 'edit', 'show']);

            Route::get('invoice-config', [InvoiceConfigController::class, 'index'])->name('invoice-config.index');
            Route::post('invoice-config', [InvoiceConfigController::class, 'update'])->name('invoice-config.update');

            Route::post('company/bulk-delete', [CompanyController::class, 'bulkDestroy'])->name('company.bulk-delete');
            Route::resource('company', CompanyController::class)->except(['create', 'edit', 'show']);

            Route::get('privilege/search-guests', [PrivilegeController::class, 'searchGuests'])->name('privilege.search-guests');
            Route::post('privilege/bulk-delete', [PrivilegeController::class, 'bulkDestroy'])->name('privilege.bulk-destroy');
            Route::post('privilege/bulk-destroy', [PrivilegeController::class, 'bulkDestroy'])->name('privilege.bulk-delete');
            Route::resource('privilege', PrivilegeController::class)->except(['create', 'edit', 'show']);

            Route::post('plans/bulk-delete', [PlanController::class, 'bulkDestroy'])->name('plans.bulk-destroy');
            Route::resource('plans', PlanController::class)->except(['create', 'edit', 'show']);

            Route::post('table-manage/bulk-delete', [TableManageController::class, 'bulkDestroy'])->name('table-manage.bulk-destroy');
            Route::resource('table-manage', TableManageController::class)->except(['create', 'edit', 'show']);
        });

        // Room Management Utilities
        Route::prefix('room-management')->name('roommanage.')->group(function () {
            Route::post('category/bulk-delete', [RoomCategoryController::class, 'bulkDestroy'])->name('category.bulk-destroy');
            Route::resource('category', RoomCategoryController::class)->except(['create', 'edit', 'show']);

            Route::post('floor/bulk-delete', [FloorController::class, 'bulkDestroy'])->name('floor.bulk-destroy');
            Route::resource('floor', FloorController::class)->except(['create', 'edit', 'show']);

            Route::post('bedding-config/bulk-delete', [BeddingConfigController::class, 'bulkDestroy'])->name('bedding-config.bulk-destroy');
            Route::resource('bedding-config', BeddingConfigController::class)->except(['create', 'edit', 'show']);

            Route::post('amenity/bulk-delete', [AmenityController::class, 'bulkDestroy'])->name('amenity.bulk-destroy');
            Route::resource('amenity', AmenityController::class)->except(['create', 'edit', 'show']);
        });

        // Housekeeping Utilities
        Route::prefix('housekeeping')->name('housekeeping.')->group(function () {
            Route::post('state/bulk-delete', [HousekeepingStateController::class, 'bulkDestroy'])->name('state.bulk-destroy');
            Route::resource('state', HousekeepingStateController::class)->except(['create', 'edit', 'show']);

            Route::post('operational/bulk-delete', [OperationalStatusController::class, 'bulkDestroy'])->name('operational.bulk-destroy');
            Route::resource('operational', OperationalStatusController::class)->except(['create', 'edit', 'show']);
        });
    });

    // Hotel Services Directory (CRUD & Status)
    Route::prefix('services')->name('services.')->group(function () {
        // Service Categories CRUD
        Route::prefix('categories')->name('categories.')->group(function () {
            Route::get('/', [ServiceCategoryController::class, 'index'])->name('index');
            Route::post('/', [ServiceCategoryController::class, 'store'])->name('store');
            Route::post('/bulk-delete', [ServiceCategoryController::class, 'bulkDestroy'])->name('bulk-destroy');
            Route::put('/{id}', [ServiceCategoryController::class, 'update'])->name('update');
            Route::delete('/{id}', [ServiceCategoryController::class, 'destroy'])->name('destroy');
            Route::post('/{id}/toggle-status', [ServiceCategoryController::class, 'toggleStatus'])->name('toggle-status');
        });

        Route::get('/', [HotelServiceController::class, 'index'])->name('index');
        Route::post('/', [HotelServiceController::class, 'store'])->name('store');
        Route::post('/bulk-delete', [HotelServiceController::class, 'bulkDestroy'])->name('bulk-destroy');
        Route::get('/{id}', [HotelServiceController::class, 'show'])->name('show');
        Route::put('/{id}', [HotelServiceController::class, 'update'])->name('update');
        Route::delete('/{id}', [HotelServiceController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/toggle-status', [HotelServiceController::class, 'toggleStatus'])->name('toggle-status');
    });
    });
});

