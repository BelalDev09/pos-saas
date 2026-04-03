<?php

namespace App\Listeners;

use App\Events\OrderCompleted;
use App\Events\StockLow;

class SendLowStockAlert
{
    public function handle(StockLow $event)
    {
        $product = $event->product;

        // Logic to send low stock alert (e.g., email, SMS, etc.)
        // For demonstration, we'll just log the alert
        \Log::warning("Low stock alert: Product '{$product->name}' has only {$product->inventory} items left.");
    }
}
