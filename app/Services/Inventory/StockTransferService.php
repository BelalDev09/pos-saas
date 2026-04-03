<?php

namespace App\Services\Inventory;

use App\Models\Inventory;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use App\Repositories\InventoryRepository;
class StockTransferService
{
    protected $inventoryRepository;

    public function __construct(InventoryRepository $inventoryRepository)
    {
        $this->inventoryRepository = $inventoryRepository;
    }

    public function transferStock($fromWarehouseId, $toWarehouseId, $productId, $quantity)
    {
        DB::beginTransaction();

        try {
            // Fetch the inventory for the source warehouse
            $fromInventory = Inventory::where('warehouse_id', $fromWarehouseId)
                ->where('product_id', $productId)
                ->firstOrFail();

            // Check if there is enough stock to transfer
            if ($fromInventory->quantity < $quantity) {
                throw new \Exception('Not enough stock to transfer');
            }

            // Deduct stock from the source warehouse
            $fromInventory->quantity -= $quantity;
            $this->inventoryRepository->update($fromInventory, ['quantity' => $fromInventory->quantity]);

            // Fetch or create the inventory for the destination warehouse
            $toInventory = Inventory::firstOrCreate(
                ['warehouse_id' => $toWarehouseId, 'product_id' => $productId],
                ['quantity' => 0]
            );

            // Add stock to the destination warehouse
            $toInventory->quantity += $quantity;
            $this->inventoryRepository->update($toInventory, ['quantity' => $toInventory->quantity]);

            // Record the stock movement
            StockMovement::create([
                'from_warehouse_id' => $fromWarehouseId,
                'to_warehouse_id' => $toWarehouseId,
                'product_id' => $productId,
                'quantity' => $quantity,
                'movement_type' => 'transfer',
            ]);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}