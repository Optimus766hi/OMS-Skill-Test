<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Services\OrderService;
use App\Models\Order;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use App\Events\OrderCreated;

class OrderServiceTest extends TestCase
{
    use RefreshDatabase; // Akan mereset database setiap kali tes dijalankan

    public function test_can_create_order_and_save_product_snapshot()
    {
        // 1. Mocking External API agar tidak benar-benar menembak ke internet saat testing
        Http::fake([
            'fakestoreapi.com/products/1' => Http::response(['id' => 1, 'title' => 'Tas', 'price' => 100000], 200),
        ]);

        // 2. Mencegah event benar-benar menjalankan Queue saat testing
        Event::fake();

        $service = app(OrderService::class);

        $payload = [
            'items' => [
                ['product_id' => 1, 'quantity' => 2]
            ]
        ];

        // Eksekusi fungsi
        $order = $service->processNewOrder($payload, 'key-test-001');

        // 3. Verifikasi Database Snapshot
        $this->assertDatabaseHas('orders', [
            'idempotency_key' => 'key-test-001',
            'status' => 'PENDING_PAYMENT',
        ]);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_name' => 'Tas',
            'price_at_order' => 100000,
            'quantity' => 2
        ]);

        // 4. Verifikasi Event Terpanggil[cite: 2]
        Event::assertDispatched(OrderCreated::class);
    }

    public function test_idempotent_order_creation_prevents_duplicate()
    {
        Http::fake([
            'fakestoreapi.com/products/1' => Http::response(['id' => 1, 'title' => 'Tas', 'price' => 100000], 200),
        ]);

        $service = app(OrderService::class);
        $payload = ['items' => [['product_id' => 1, 'quantity' => 1]]];

        // Request pertama
        $order1 = $service->processNewOrder($payload, 'key-duplicate-999');

        // Request kedua dengan Idempotency Key yang sama[cite: 2]
        $order2 = $service->processNewOrder($payload, 'key-duplicate-999');

        // Memastikan ID yang dikembalikan adalah ID yang sama, bukan membuat baris baru
        $this->assertEquals($order1->id, $order2->id);

        // Memastikan di database hanya ada 1 data order
        $this->assertDatabaseCount('orders', 1);
    }
}
