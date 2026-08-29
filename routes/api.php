<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\CustomerAuthController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\TechnicianAuthController;
use App\Http\Controllers\Api\TechnicianOrderController;
use App\Http\Controllers\Api\TechnicianWalletController;
use App\Http\Controllers\Api\Admin\FinanceController;
use App\Http\Controllers\Api\Admin\ServiceController as AdminServiceController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\Admin\ContentController;
use App\Http\Controllers\Api\Admin\SettingController;

/*
|--------------------------------------------------------------------------
| API Routes - Qondos Application
|--------------------------------------------------------------------------
*/

// --------------------------------------------------------------
// عام
// --------------------------------------------------------------

Route::get('/ping', function () {
    return response()->json(['status' => 'ok', 'timestamp' => now()]);
});

Route::prefix('services')->group(function () {
    Route::get('/categories', [ServiceController::class, 'categories']);
    Route::get('/categories/{id}/subcategories', [ServiceController::class, 'subcategories']);
    Route::get('/subcategories/{id}/maintenance', [ServiceController::class, 'maintenance']);
    Route::get('/tree', [ServiceController::class, 'tree']);
});

// --------------------------------------------------------------
// العميل
// --------------------------------------------------------------

Route::prefix('customer')->group(function () {

    // عام
    Route::middleware('locale')->group(function () {
        Route::post('/register', [CustomerAuthController::class, 'register']);
        Route::post('/login',    [CustomerAuthController::class, 'login']);
    });

    // محمي
    Route::middleware(['auth:sanctum', 'locale'])->group(function () {
        Route::get('/profile', [CustomerAuthController::class, 'profile']);
        Route::post('/location', [CustomerAuthController::class, 'updateLocation']);
        Route::post('/logout', [CustomerAuthController::class, 'logout']);
        Route::put('/language', [CustomerAuthController::class, 'updateLanguage']);

        // طلبات الصيانة
        Route::post('/orders', [OrderController::class, 'store']);
        Route::get('/orders', [OrderController::class, 'index']);
        Route::post('/orders/{order}/confirm-technician', [OrderController::class, 'confirmTechnician']);
        Route::post('/orders/{order}/confirm-completion', [OrderController::class, 'confirmCompletion']);

        // طلبات خاصة
        Route::post('/special-orders', [OrderController::class, 'storeSpecial']);
        Route::get('/special-orders/{order}/bids', [OrderController::class, 'showBids']);
        Route::post('/bids/{bid}/decision', [OrderController::class, 'decisionBid']);
    });
});

// --------------------------------------------------------------
// الفني
// --------------------------------------------------------------

Route::prefix('technician')->group(function () {

    // عام
    Route::middleware('locale')->group(function () {
        Route::post('/register', [TechnicianAuthController::class, 'register']);
        Route::post('/login',    [TechnicianAuthController::class, 'login']);
    });

    // محمي
    Route::middleware(['auth:sanctum', 'technician', 'locale'])->group(function () {
        Route::get('/profile', [TechnicianAuthController::class, 'profile']);
        Route::post('/logout', [TechnicianAuthController::class, 'logout']);
        Route::post('/toggle-availability', [TechnicianAuthController::class, 'toggleAvailability']);
        Route::post('/location', [TechnicianAuthController::class, 'updateLocation']);
        Route::put('/language', [TechnicianAuthController::class, 'updateLanguage']);

        // طلبات الصيانة
        Route::get('/orders/new', [TechnicianOrderController::class, 'newOrders']);
        Route::post('/orders/{order}/accept', [TechnicianOrderController::class, 'accept']);
        Route::post('/orders/{order}/complete', [TechnicianOrderController::class, 'complete']);

        // طلبات خاصة
        Route::get('/special-orders', [TechnicianOrderController::class, 'specialOrders']);
        Route::post('/special-orders/{order}/bid', [TechnicianOrderController::class, 'placeBid']);

        // المحفظة
        Route::get('/wallet', [TechnicianWalletController::class, 'index']);
        Route::post('/wallet/payout', [TechnicianWalletController::class, 'payoutRequest']);
    });
});

// --------------------------------------------------------------
// الإدارة
// --------------------------------------------------------------

Route::post('/admin/login', [CustomerAuthController::class, 'login']);

Route::prefix('admin')->middleware(['auth:sanctum', 'admin', 'locale'])->group(function () {

    // مالية
    Route::get('/payouts', [FinanceController::class, 'payouts']);
    Route::post('/payouts/{transaction}/approve', [FinanceController::class, 'approvePayout']);
    Route::post('/payouts/{transaction}/reject', [FinanceController::class, 'rejectPayout']);
    Route::get('/finance/report', [FinanceController::class, 'report']);

    // مستخدمين
    Route::get('/users', [UserController::class, 'index']);
    Route::get('/users/{user}', [UserController::class, 'show']);
    Route::post('/users', [UserController::class, 'store']);
    Route::put('/users/{user}', [UserController::class, 'update']);
    Route::delete('/users/{user}', [UserController::class, 'destroy']);
    Route::patch('/users/{user}/toggle-approval', [UserController::class, 'toggleApproval']);
    Route::patch('/users/{user}/toggle-block', [UserController::class, 'toggleBlock']);

    // خدمات
    Route::apiResource('services', AdminServiceController::class);

    // محتوى
    Route::apiResource('contents', ContentController::class);

    // إعدادات
    Route::get('/settings', [SettingController::class, 'index']);
    Route::put('/settings/{key}', [SettingController::class, 'update']);
});