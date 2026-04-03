<?php 

namespace App\Observers;
use App\Events\OrderCompleted;
use App\Models\Order;
class OrderObserver
{
    public function updated(Order $order)
    {
        if ($order->status === 'completed') {
            event(new OrderCompleted($order));
        }
    }
}