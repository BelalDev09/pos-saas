<?php

namespace App\Services\Pos;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class CartService
{
    private string $cartKey;

    public function __construct(
        private readonly int $tenantId,
        private readonly int $storeId,
        private readonly string $sessionId
    ) {
        $this->cartKey = "cart:{$tenantId}:{$storeId}:{$sessionId}";
    }

    public function addItem(int $variantId, float $qty = 1): array
    {
        $variant = ProductVariant::with('product')
            ->whereHas('product', fn($q) => $q->where('tenant_id', $this->tenantId))
            ->findOrFail($variantId);

        $cart = $this->getCart();
        $key = "variant_{$variantId}";

        if (isset($cart[$key])) {
            $cart[$key]['quantity'] += $qty;
        } else {
            $cart[$key] = [
                'variant_id'   => $variant->id,
                'product_id'   => $variant->product_id,
                'name'         => $variant->product->name,
                'variant_name' => $variant->name,
                'sku'          => $variant->sku,
                'barcode'      => $variant->barcode,
                'unit_price'   => $variant->effective_price,
                'cost_price'   => $variant->product->cost_price,
                'tax_rate'     => $variant->product->taxRate?->rate ?? 0,
                'quantity'     => $qty,
                'discount'     => 0,
            ];
        }

        $this->saveCart($cart);
        return $this->totals();
    }

    public function updateQty(int $variantId, float $qty): array
    {
        $cart = $this->getCart();
        $key = "variant_{$variantId}";

        if ($qty <= 0) {
            unset($cart[$key]);
        } else {
            $cart[$key]['quantity'] = $qty;
        }

        $this->saveCart($cart);
        return $this->totals();
    }

    public function applyDiscount(int $variantId, float $discount, string $type = 'flat'): array
    {
        $cart = $this->getCart();
        $key = "variant_{$variantId}";

        if (isset($cart[$key])) {
            $cart[$key]['discount']      = $discount;
            $cart[$key]['discount_type'] = $type;
        }

        $this->saveCart($cart);
        return $this->totals();
    }

    public function totals(): array
    {
        $cart = $this->getCart();
        $subtotal = 0;
        $taxTotal = 0;
        $discountTotal = 0;
        $items = [];

        foreach ($cart as $item) {
            $lineSubtotal = $item['unit_price'] * $item['quantity'];

            $itemDiscount = match ($item['discount_type'] ?? 'flat') {
                'percent' => $lineSubtotal * ($item['discount'] / 100),
                default   => $item['discount'] * $item['quantity'],
            };

            $taxable  = $lineSubtotal - $itemDiscount;
            $lineTax  = $taxable * ($item['tax_rate'] / 100);
            $lineTotal = $taxable + $lineTax;

            $subtotal      += $lineSubtotal;
            $discountTotal += $itemDiscount;
            $taxTotal      += $lineTax;

            $items[] = array_merge($item, [
                'line_subtotal' => round($lineSubtotal, 4),
                'line_discount' => round($itemDiscount, 4),
                'line_tax'      => round($lineTax, 4),
                'line_total'    => round($lineTotal, 4),
            ]);
        }

        return [
            'items'          => $items,
            'subtotal'       => round($subtotal, 4),
            'discount_total' => round($discountTotal, 4),
            'tax_total'      => round($taxTotal, 4),
            'grand_total'    => round($subtotal - $discountTotal + $taxTotal, 4),
            'item_count'     => count($items),
        ];
    }

    public function getCart(): array
    {
        return Cache::get($this->cartKey, []);
    }

    private function saveCart(array $cart): void
    {
        Cache::put($this->cartKey, $cart, now()->addHours(8));
    }

    public function clear(): void
    {
        Cache::forget($this->cartKey);
    }
}
