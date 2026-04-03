<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

class StockTransferred
{
    use Dispatchable;

    public $product;
    public $quantity;
    public $fromLocation;
    public $toLocation;

    public function __construct($product, $quantity, $fromLocation, $toLocation)
    {
        $this->product = $product;
        $this->quantity = $quantity;
        $this->fromLocation = $fromLocation;
        $this->toLocation = $toLocation;
    }
}
