<?php

namespace App\Listeners;

use App\Events\OrderCompleted;
use App\Events\StockLow;

class UpdateCustomerPoints
{
    public function handle(OrderCompleted $event)
    {
        $order = $event->order;
        $customer = $order->customer;

        // Calculate points based on order total (e.g., 1 point per $10 spent)
        $pointsEarned = floor($order->total / 10);

        // Update customer's points
        $customer->points += $pointsEarned;
        $customer->save();

        \Log::info("Customer '{$customer->name}' earned {$pointsEarned} points from order #{$order->id}.");
    }
}
