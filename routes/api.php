<?php

use app\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Inventory\InventoryController;
use App\Http\Controllers\Api\V1\Orders\CartController;
use App\Http\Controllers\Api\V1\Orders\OrderController;
use App\Http\Controllers\Api\V1\Products\ProductController;
use App\Http\Controllers\Api\V1\Products\VariantController;
use App\Http\Controllers\Api\V1\Reports\ReportController;
use App\Http\Controllers\Web\POS\CheckoutController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
// routes/api.php

Route::prefix('v1')->middleware(['throttle:api', 'auth:sanctum'])->group(function () {

    // Auth
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    // POS Cart (high-frequency, cache-heavy)
    Route::prefix('pos')->middleware('check.register')->group(function () {
        Route::get('/cart', [CartController::class, 'show']);
        Route::post('/cart/items', [CartController::class, 'addItem']);
        Route::patch('/cart/items/{variantId}', [CartController::class, 'updateItem']);
        Route::delete('/cart/items/{variantId}', [CartController::class, 'removeItem']);
        Route::post('/cart/coupon', [CartController::class, 'applyCoupon']);
        Route::delete('/cart', [CartController::class, 'clear']);
        Route::post('/checkout', [CheckoutController::class, 'complete']);
    });

    // Products
    Route::apiResource('products', ProductController::class);
    Route::get('/products/barcode/{barcode}', [ProductController::class, 'findByBarcode']);
    Route::get('/products/search', [ProductController::class, 'search']);
    Route::apiResource('products.variants', VariantController::class)->shallow();

    // Inventory
    Route::get('/inventory', [InventoryController::class, 'index']);
    Route::post('/inventory/adjustments', [InventoryController::class, 'adjust']);
    Route::post('/inventory/transfers', [StockTransferController::class, 'store']);

    // Orders & Returns
    Route::apiResource('orders', OrderController::class)->only(['index', 'show']);
    Route::post('/orders/{order}/refund', [RefundController::class, 'store']);

    // Purchases
    Route::apiResource('purchase-orders', PurchaseOrderController::class);
    Route::post('/purchase-orders/{po}/receive', [PurchaseOrderController::class, 'receive']);

    // Reports
    Route::prefix('reports')->group(function () {
        Route::get('/sales', [ReportController::class, 'sales']);
        Route::get('/inventory', [ReportController::class, 'inventory']);
        Route::get('/profit-loss', [ReportController::class, 'profitLoss']);
        Route::get('/dashboard', [ReportController::class, 'dashboard']);
    });

    // Registers
    Route::post('/registers/{register}/open', [RegisterController::class, 'open']);
    Route::post('/registers/{register}/close', [RegisterController::class, 'close']);
});
