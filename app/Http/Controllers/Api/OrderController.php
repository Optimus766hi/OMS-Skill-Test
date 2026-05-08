<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\OrderService;
use App\Repositories\OrderRepository;
use Illuminate\Http\Request;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function create(StoreOrderRequest $request, OrderService $orderService)
    {
        $idempotencyKey = $request->header('Idempotency-Key');
        if (!$idempotencyKey) return response()->json(['error' => 'Idempotency Key Required'], 400);

        try {
            $order = $orderService->processNewOrder($request->validated(), $idempotencyKey);

            return response()->json([
                'message' => 'Order Created',
                'data' => new OrderResource($order)
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // Endpoint simulasi Webhook Payment dari Gateway
    public function paymentWebhook(Request $request)
    {
        $orderId = $request->input('order_id');
        $paymentStatus = $request->input('status'); // 'SUCCESS' atau 'FAILED'

        // Panggil event, BUKAN update langsung ke repository
        event(new \App\Events\PaymentReceived($orderId, $paymentStatus));

        return response()->json(['message' => 'Webhook diproses secara background']);
    }

    public function shippingWebhook(Request $request)
    {
        // Simulasi kurir menembak endpoint ini saat paket sampai
        $trackingNumber = $request->input('tracking_number');
        $deliveryStatus = $request->input('status'); // misal: 'DELIVERED'

        if ($deliveryStatus === 'DELIVERED') {
            $order = Order::where('tracking_number', $trackingNumber)->first();
            // AWAL TRANSAKSI
            DB::transaction(function () use ($order) {
                if ($order && $order->status === 'SHIPPED') {
                    $order->update(['status' => 'COMPLETED']);

                    // Panggil helper stok agar fisik barang resmi berubah jadi SOLD
                    app(OrderRepository::class)->handleStockOnStatusChange($order, 'COMPLETED');
                    app(OrderRepository::class)->handleStatusHistory($order, 'COMPLETED');
                }
            });
        }
        return response()->json(['message' => 'Shipping status updated']);
    }
}
