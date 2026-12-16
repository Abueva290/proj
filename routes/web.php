<?php

use App\Http\Controllers\Account\AccountController;
use App\Http\Controllers\Approval\ApprovalController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Inventory\InventoryRecordController;
use App\Http\Controllers\Inventory\StockController;
use App\Http\Controllers\Inventory\CategoryController;
use App\Http\Controllers\Inventory\DeliveryController;
use App\Http\Controllers\Inventory\SupplierController;
use App\Http\Controllers\Requests\EncodingController;
use App\Http\Controllers\Notifications\NotificationController;
use App\Http\Controllers\Requests\InventoryRequestController;
use App\Http\Controllers\Requests\RequestDetailController;
use App\Http\Controllers\Reports\ReportController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

require __DIR__.'/auth.php';

Route::middleware('auth')->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('requests/{inventoryRequest}', [RequestDetailController::class, 'show'])->name('requests.show');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::get('notifications/{notification}/open', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

    Route::get('account', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('account', [AccountController::class, 'update'])->name('account.update');

    Route::middleware('role:supervisor,controller')->group(function () {
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    });

    Route::middleware('role:supervisor')->group(function () {
        Route::get('inventory-requests', [InventoryRequestController::class, 'index'])->name('inventory-requests.index');
        Route::post('inventory-requests', [InventoryRequestController::class, 'store'])->name('inventory-requests.store');
    });

    Route::middleware('role:staff')->group(function () {
        Route::get('encoding', [EncodingController::class, 'index'])->name('encoding.index');
        Route::post('encoding', [EncodingController::class, 'store'])->name('encoding.store');

        Route::get('deliveries', [DeliveryController::class, 'index'])->name('deliveries.index');
        Route::post('deliveries/{inventoryRequest}/receive', [DeliveryController::class, 'receive'])->name('deliveries.receive');

        Route::get('stock-in', [StockController::class, 'stockInIndex'])->name('stock-in.index');
        Route::post('stock-in', [StockController::class, 'stockIn'])->name('stock-in.store');
        Route::get('stock-out', [StockController::class, 'stockOutIndex'])->name('stock-out.index');
        Route::post('stock-out', [StockController::class, 'stockOut'])->name('stock-out.store');
    });

    Route::middleware('role:controller')->group(function () {
        Route::get('approval', [ApprovalController::class, 'index'])->name('approval.index');
        Route::post('approval/bulk/approve', [ApprovalController::class, 'bulkApprove'])->name('approval.bulk-approve');
        Route::post('approval/bulk/reject', [ApprovalController::class, 'bulkReject'])->name('approval.bulk-reject');
        Route::post('approval/{inventoryRequest}/approve', [ApprovalController::class, 'approve'])->name('approval.approve');
        Route::post('approval/{inventoryRequest}/reject', [ApprovalController::class, 'reject'])->name('approval.reject');

        Route::get('inventory-records', [InventoryRecordController::class, 'index'])->name('inventory-records.index');
        Route::post('inventory-records', [InventoryRecordController::class, 'store'])->name('inventory-records.store');
        Route::put('inventory-records/{inventoryItem}', [InventoryRecordController::class, 'update'])->name('inventory-records.update');
        Route::post('inventory-records/{inventoryItem}/archive', [InventoryRecordController::class, 'archive'])->name('inventory-records.archive');
        Route::post('inventory-records/{inventoryItem}/restore', [InventoryRecordController::class, 'restore'])->name('inventory-records.restore');

        Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('categories/{category}', [CategoryController::class, 'update'])->name('categories.update');

        Route::get('suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
        Route::post('suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::put('suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
        Route::post('suppliers/{supplier}/archive', [SupplierController::class, 'archive'])->name('suppliers.archive');
        Route::post('suppliers/{supplier}/restore', [SupplierController::class, 'restore'])->name('suppliers.restore');
    });
});
