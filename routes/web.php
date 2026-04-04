<?php

use App\Http\Controllers\Api\V1\Inventory\InventoryController;
use App\Http\Controllers\Api\V1\Reports\ReportController;
use App\Http\Controllers\Web\Customers\CustomerController;
use App\Http\Controllers\Web\POS\CheckoutController;
use App\Http\Controllers\Web\POS\PosController;
use App\Http\Controllers\Web\Products\ProductController;
use App\Http\Controllers\Web\Purchases\PurchaseOrderController;
use App\Http\Controllers\Web\Settings\SettingsController;
use Illuminate\Support\Facades\Route;

// ── Auth Routes (Breeze) 
require __DIR__ . '/auth.php';

// ── Authenticated + Tenant-scoped Routes 
Route::middleware([
    'auth',
    'verified',
    \App\Http\Middleware\IdentifyTenant::class,
    \App\Http\Middleware\ScopeTenant::class,
    \App\Http\Middleware\LogActivity::class,
])->group(function () {

    // Dashboard
    Route::get('/', fn() => redirect()->route('pos.index'))->name('home');
    Route::get('/dashboard', [ReportController::class, 'dashboard'])->name('dashboard');

    // ── POS 
    Route::prefix('pos')->name('pos.')->middleware('permission:pos.access')->group(function () {
        Route::get('/', [PosController::class, 'index'])->name('index');
        Route::get('/sessions/{session}', [PosController::class, 'session'])->name('session');
        Route::post('/sessions', [PosController::class, 'openSession'])->name('sessions.open');
        Route::patch('/sessions/{session}/close', [PosController::class, 'closeSession'])->name('sessions.close');

        // Cart AJAX endpoints
        Route::prefix('cart')->name('cart.')->group(function () {
            Route::get('/', [CheckoutController::class, 'cart'])->name('show');
            Route::post('/items', [CheckoutController::class, 'addItem'])->name('items.add');
            Route::patch('/items/{variantId}', [CheckoutController::class, 'updateItem'])->name('items.update');
            Route::delete('/items/{variantId}', [CheckoutController::class, 'removeItem'])->name('items.remove');
            Route::post('/coupon', [CheckoutController::class, 'applyCoupon'])->name('coupon.apply');
            Route::delete('/coupon', [CheckoutController::class, 'removeCoupon'])->name('coupon.remove');
            Route::delete('/', [CheckoutController::class, 'clearCart'])->name('clear');
        });

        Route::post('/checkout', [CheckoutController::class, 'checkout'])->name('checkout');
        Route::get('/receipts/{order}', [CheckoutController::class, 'receipt'])->name('receipt');
        Route::get('/receipts/{order}/print', [CheckoutController::class, 'printReceipt'])->name('receipt.print');
    });

    // ── Products 
    Route::prefix('products')->name('products.')->middleware('permission:products.view')->group(function () {
        Route::get('/', [ProductController::class, 'index'])->name('index');
        Route::get('/create', [ProductController::class, 'create'])
            ->name('create')
            ->middleware('permission:products.create');
        Route::post('/', [ProductController::class, 'store'])
            ->name('store')
            ->middleware('permission:products.create');
        Route::get('/{id}', [ProductController::class, 'show'])->name('show');
        Route::get('/{id}/edit', [ProductController::class, 'edit'])
            ->name('edit')
            ->middleware('permission:products.update');
        Route::put('/{id}', [ProductController::class, 'update'])
            ->name('update')
            ->middleware('permission:products.update');
        Route::delete('/{id}', [ProductController::class, 'destroy'])
            ->name('destroy')
            ->middleware('permission:products.delete');
    });

    // ── Inventory 
    Route::prefix('inventory')->name('inventory.')->middleware('permission:inventory.view')->group(function () {
        Route::get('/', [InventoryController::class, 'index'])->name('index');
        Route::post('/adjust', [InventoryController::class, 'adjust'])
            ->name('adjust')
            ->middleware('permission:inventory.adjust');
        Route::post('/transfer', [InventoryController::class, 'transfer'])
            ->name('transfer')
            ->middleware('permission:inventory.transfer');
    });

    // ── Purchases 
    Route::resource('purchases', PurchaseOrderController::class)
        ->middleware('permission:purchases.view');

    // ── Customers 
    Route::resource('customers', CustomerController::class)
        ->middleware('permission:customers.view');

    // ── Reports 
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/sales', [ReportController::class, 'sales'])
            ->name('sales')
            ->middleware('permission:reports.view_sales');
        Route::get('/inventory', [ReportController::class, 'inventory'])
            ->name('inventory')
            ->middleware('permission:reports.view_inventory');
        Route::get('/profit-loss', [ReportController::class, 'profitLoss'])
            ->name('profit-loss')
            ->middleware('permission:reports.view_financial');
    });

    // ── Settings 
    Route::prefix('settings')->name('settings.')->middleware('permission:settings.view')->group(function () {
        Route::get('/', [SettingsController::class, 'index'])->name('index');
        Route::post('/', [SettingsController::class, 'update'])->name('update');
        Route::resource('/stores', \App\Http\Controllers\Web\Settings\StoreController::class);
        Route::resource('/users', \App\Http\Controllers\Web\Settings\UserController::class);
        Route::resource('/tax-rates', \App\Http\Controllers\Web\Settings\TaxRateController::class);
    });
});
