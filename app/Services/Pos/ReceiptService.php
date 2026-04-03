<?php

namespace App\Services\Pos;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class ReceiptService
{
    public function generateReceipt(Collection $cartItems)
    {
        $receiptItems = $cartItems->map(function ($item) {
            $product = Product::find($item['product_id']);
            $variant = ProductVariant::find($item['variant_id']);

            return [
                'name' => $product->name . ' - ' . $variant->name,
                'quantity' => $item['quantity'],
                'price' => $variant->price,
                'total' => $variant->price * $item['quantity'],
            ];
        });

        return [
            'items' => $receiptItems,
            'total_amount' => $receiptItems->sum('total'),
        ];
    }
}
