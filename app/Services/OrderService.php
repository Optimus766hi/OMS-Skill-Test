<?php

namespace App\Services;

use App\Models\Order;
use App\Repositories\OrderRepository;
use App\Clients\ProductClient;
use App\Events\OrderCreated;
use App\Clients\ShippingClient;
use Exception;

class OrderService
{
    protected $orderRepo;
    protected $productClient;
    protected $shippingClient;

    public function __construct(OrderRepository $orderRepo, ProductClient $productClient, ShippingClient $shippingClient)
    {
        $this->orderRepo = $orderRepo;
        $this->productClient = $productClient;
        $this->shippingClient = $shippingClient;
    }

    public function processNewOrder(array $requestData, string $idempotencyKey)
    {
        // 1. Idempotency Check: Hindari double order
        $existingOrder = Order::where('idempotency_key', $idempotencyKey)->first();
        if ($existingOrder) {
            return $existingOrder;
        }

        $totalAmount = 0;
        $totalWeightGrams = 0;
        $snapshotItems = [];

        foreach ($requestData['items'] as $item) {
            $productApi = $this->productClient->getProduct($item['product_id']);

            // Misal berat default 500gr per item jika tidak ada di API
            $productWeight = $productApi['weight'] ?? 500;
            $totalWeightGrams += ($productWeight * $item['quantity']);

            $subtotal = $productApi['price'] * $item['quantity'];
            $totalAmount += $subtotal;

            $snapshotItems[] = [
                'product_id' => $productApi['id'],
                'product_name' => $productApi['title'],
                'price_at_order' => $productApi['price'],
                'quantity' => $item['quantity'],
            ];
        }

        // Menggunakan ID dari Postman secara dinamis
        $shippingCost = $this->shippingClient->calculateShippingCost(
            $requestData['origin_id'],
            $requestData['destination_id'],
            $totalWeightGrams,
            $requestData['courier'] ?? 'jne'
        );

        $totalAmount += $shippingCost;

        $orderData = [
            'order_number' => \App\Models\Order::generateNomorTransaksi(),
            'idempotency_key' => $idempotencyKey,
            'status' => 'PENDING_PAYMENT',
            'total_amount' => $totalAmount,
            'weight' => $totalWeightGrams,
            'shipping_cost' => $shippingCost,
            'origin_details' => $requestData['origin_id'],
            'destination_details' => $requestData['destination_id'],
            'shipping_cost' => $shippingCost,
            'shipping_courier' => $requestData['courier'] ?? 'jne',
            'customer_email' => $requestData['customer_email'],
        ];

        $order = $this->orderRepo->createWithItems($orderData, $snapshotItems);

        // Trigger event agar Queue Payment berjalan
        event(new \App\Events\OrderCreated($order));

        return $order;
    }
}
