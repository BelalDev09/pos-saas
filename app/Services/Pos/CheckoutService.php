<?php

namespace App\Services\Pos;

use App\Models\Order;
use App\Models\OrderItem;
use App\Events\OrderCompleted;
use App\Services\Inventory\InventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutService
{
    public function __construct(
        private readonly CartService      $cartService,
        private readonly InventoryService $inventoryService
    ) {}

    public function complete(array $payload): Order
    {
        return DB::transaction(function () use ($payload) {
            $cart = $this->cartService->totals();

            if (empty($cart['items'])) {
                throw new \RuntimeException('Cart is empty');
            }

            // Validate stock availability before creating order
            foreach ($cart['items'] as $item) {
                $this->inventoryService->assertStock(
                    $item['product_id'],
                    $payload['store_id'],
                    $item['quantity']
                );
            }

            $order = Order::create([
                'tenant_id'       => $payload['tenant_id'],
                'store_id'        => $payload['store_id'],
                'register_id'     => $payload['register_id'],
                'customer_id'     => $payload['customer_id'] ?? null,
                'cashier_id'      => $payload['cashier_id'],
                'order_number'    => $this->generateOrderNumber($payload['store_id']),
                'status'          => 'completed',
                'subtotal'        => $cart['subtotal'],
                'discount_amount' => $cart['discount_total'],
                'tax_amount'      => $cart['tax_total'],
                'total'           => $cart['grand_total'],
                'amount_tendered' => $payload['amount_tendered'],
                'change_amount'   => $payload['amount_tendered'] - $cart['grand_total'],
                'payment_method'  => $payload['payment_method'],
                'completed_at'    => now(),
            ]);

            foreach ($cart['items'] as $item) {
                OrderItem::create([
                    'order_id'           => $order->id,
                    'product_variant_id' => $item['variant_id'],
                    'quantity'           => $item['quantity'],
                    'unit_price'         => $item['unit_price'],
                    'discount'           => $item['line_discount'],
                    'tax'                => $item['line_tax'],
                    'total'              => $item['line_total'],
                ]);

                // Deduct inventory with movement log
                $this->inventoryService->deduct(
                    productId: $item['product_id'],
                    storeId: $payload['store_id'],
                    quantity: $item['quantity'],
                    reference: $order->order_number,
                    userId: $payload['cashier_id']
                );
            }

            $this->cartService->clear();

            event(new OrderCompleted($order));

            return $order->load(['items.variant.product', 'customer', 'cashier']);
        });
    }

    private function generateOrderNumber(int $storeId): string
    {
        $prefix = 'ORD-' . str_pad($storeId, 3, '0', STR_PAD_LEFT);
        $sequence = DB::selectOne(
            'SELECT COUNT(*) + 1 as next FROM orders WHERE store_id = ?',
            [$storeId]
        )->next;

        return $prefix . '-' . str_pad($sequence, 6, '0', STR_PAD_LEFT);
    }
}
