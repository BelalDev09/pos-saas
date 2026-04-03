<?php

namespace App\Listeners;
use App\Events\OrderCompleted;
use App\Events\StockLow;
class DeductInventory
{
    public function handle(OrderCompleted $event)
    {
        $order = $event->order;

        foreach ($order->items as $item) {
            $product = $item->product;
            $quantity = $item->quantity;

            // Deduct inventory
            $product->inventory -= $quantity;
            $product->save();

            // Check if stock is low
            if ($product->inventory < 10) { // Threshold for low stock
                event(new StockLow($product));
            }
        }
    }
}