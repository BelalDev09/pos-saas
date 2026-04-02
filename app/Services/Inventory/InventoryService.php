<?php

namespace App\Services\Inventory;

use App\Models\Inventory;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class InventoryService
{
    public function getStock(int $productId, int $storeId): float
    {
        $key = "stock:{$productId}:{$storeId}";

        return Cache::remember($key, 300, function () use ($productId, $storeId) {
            return Inventory::where('product_id', $productId)
                ->where('store_id', $storeId)
                ->value('quantity') ?? 0;
        });
    }

    public function deduct(int $productId, int $storeId, float $quantity, string $reference, int $userId): void
    {
        DB::transaction(function () use ($productId, $storeId, $quantity, $reference, $userId) {
            // Pessimistic lock prevents overselling
            $inventory = Inventory::where('product_id', $productId)
                ->where('store_id', $storeId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($inventory->quantity < $quantity && !$inventory->product->allow_negative_stock) {
                throw new \RuntimeException("Insufficient stock for product {$productId}");
            }

            $inventory->decrement('quantity', $quantity);

            StockMovement::create([
                'product_id' => $productId,
                'store_id'   => $storeId,
                'type'       => 'sale',
                'quantity'   => -$quantity,
                'reference'  => $reference,
                'created_by' => $userId,
                'moved_at'   => now(),
            ]);

            // Invalidate cache immediately
            Cache::forget("stock:{$productId}:{$storeId}");

            // Fire low stock alert if needed
            if ($inventory->fresh()->quantity <= $inventory->reorder_level) {
                event(new \App\Events\StockLow($inventory->fresh()));
            }
        });
    }

    public function assertStock(int $productId, int $storeId, float $quantity): void
    {
        $available = $this->getStock($productId, $storeId);
        $product = \App\Models\Product::find($productId);

        if (!$product->allow_negative_stock && $available < $quantity) {
            throw new \App\Exceptions\InsufficientStockException(
                "Only {$available} units available for product #{$productId}"
            );
        }
    }
}
