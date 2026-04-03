<?php

namespace App\Services\Purchase;

use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;
use App\Repositories\InventoryRepository;

class PurchaseOrderService
{
    protected $orderRepository;
    protected $productRepository;
    protected $inventoryRepository;

    public function __construct(
        OrderRepository $orderRepository,
        ProductRepository $productRepository,
        InventoryRepository $inventoryRepository
    ) {
        $this->orderRepository = $orderRepository;
        $this->productRepository = $productRepository;
        $this->inventoryRepository = $inventoryRepository;
    }

    public function createPurchaseOrder(array $data)
    {
        // Create order
        $order = $this->orderRepository->create($data);

        // Update inventory
        foreach ($data['products'] as $productData) {
            $inventory = $this->inventoryRepository->update(
                $this->inventoryRepository->findByProductId($productData['id']),
                ['quantity' => -$productData['quantity']]
            );
        }

        return $order;
    }
}
