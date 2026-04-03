<?php

namespace App\Services\Report;

use App\Models\Inventory;

class InventoryReportService
{
    public function generateReport()
    {
        $inventoryData = Inventory::all();
        // Process the inventory data to generate the report
        return $inventoryData;
    }
}
