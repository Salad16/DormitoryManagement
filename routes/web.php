<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BuildingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LeaseController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\PortalReservationController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : view('welcome'))->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:6,1');
});

// Any signed-in, active user (admin, staff or tenant).
Route::middleware(['auth', 'can:access-system'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard'); // tenants are redirected to the portal
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // ---- Tenant self-service portal --------------------------------------
    Route::middleware('can:tenant-portal')->prefix('portal')->name('portal.')->group(function () {
        Route::get('/', [PortalController::class, 'index'])->name('index');
        Route::get('bills', [PortalController::class, 'bills'])->name('bills');
        Route::get('invoices/{invoice}', [PortalController::class, 'invoice'])->name('invoice');
        Route::get('reserve', [PortalReservationController::class, 'create'])->name('reserve.create');
        Route::post('reserve', [PortalReservationController::class, 'store'])->name('reserve.store');
        Route::post('reservations/{reservation}/cancel', [PortalReservationController::class, 'cancel'])->name('reservations.cancel');
    });

    // ---- Management area (admin + staff only) ----------------------------
    Route::middleware('can:staff-area')->group(function () {
        // Admin only
        Route::middleware('can:manage-users')->group(function () {
            Route::resource('users', UserController::class)->except(['show', 'destroy']);
            Route::patch('users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');
        });
        Route::middleware('can:view-audit')->get('audit', [AuditLogController::class, 'index'])->name('audit.index');
        Route::middleware('can:manage-master-data')->group(function () {
            Route::resource('buildings', BuildingController::class)->except(['index', 'show']);
            Route::resource('rooms', RoomController::class)->except(['index', 'show']);
            Route::delete('tenants/{tenant}', [TenantController::class, 'destroy'])->name('tenants.destroy');
        });
        Route::post('leases/{lease}/terminate', [LeaseController::class, 'terminate'])->middleware('can:terminate-lease')->name('leases.terminate');
        Route::post('invoices/{invoice}/void', [InvoiceController::class, 'void'])->middleware('can:void-invoice')->name('invoices.void');

        // Admin + staff
        Route::get('buildings', [BuildingController::class, 'index'])->name('buildings.index');
        Route::get('rooms', [RoomController::class, 'index'])->name('rooms.index');
        Route::get('rooms/{room}', [RoomController::class, 'show'])->name('rooms.show');

        Route::resource('tenants', TenantController::class)->except(['destroy']);

        Route::resource('leases', LeaseController::class)->only(['index', 'create', 'store', 'show']);
        Route::post('leases/{lease}/activate', [LeaseController::class, 'activate'])->name('leases.activate');
        Route::post('leases/{lease}/complete', [LeaseController::class, 'complete'])->name('leases.complete');
        Route::post('leases/{lease}/cancel', [LeaseController::class, 'cancel'])->name('leases.cancel');

        Route::resource('invoices', InvoiceController::class)->only(['index', 'create', 'store', 'show']);
        Route::get('invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
        Route::post('invoices/{invoice}/payments', [PaymentController::class, 'store'])->name('payments.store');

        Route::get('reservations', [ReservationController::class, 'index'])->name('reservations.index');
        Route::get('reservations/{reservation}', [ReservationController::class, 'show'])->name('reservations.show');
        Route::post('reservations/{reservation}/approve', [ReservationController::class, 'approve'])->name('reservations.approve');
        Route::post('reservations/{reservation}/reject', [ReservationController::class, 'reject'])->name('reservations.reject');

        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/{key}', [ReportController::class, 'show'])->name('reports.show');
    });
});
