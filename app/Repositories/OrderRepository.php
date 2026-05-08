<?php

namespace App\Repositories;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use App\Events\LowStockDetected;

class OrderRepository
{
    public function createWithItems(array $orderData, array $items)
    {
        return DB::transaction(function () use ($orderData, $items) {
            // 1. Simpan Header Order
            $order = Order::create($orderData);

            // 2. Catat Histori Awal: Pesanan Dibuat (CREATED)
            DB::table('order_status_histories')->insert([
                'order_id' => $order->id,
                'status' => 'CREATED',
                'triggered_at' => now()
            ]);

            foreach ($items as $item) {
                // Simpan ke tabel order_items sebagai bukti transaksi/detail pesanan
                $order->items()->create($item);

                // 3. Logika Inventori (FIFO)
                $availableItems = DB::table('product_stock_details')
                    ->where('product_id', $item['product_id'])
                    ->where('status', 'AVAILABLE')
                    ->orderBy('purchased_in_at', 'asc')
                    ->limit($item['quantity'])
                    ->lockForUpdate()
                    ->get();

                if ($availableItems->count() < $item['quantity']) {
                    throw new \Exception("Stok fisik untuk produk {$item['product_name']} tidak mencukupi.");
                }

                $totalValueToReduce = $availableItems->sum('unit_price');

                // 4. Update status fisik barang menjadi RESERVED (di-booking oleh Order ini)
                DB::table('product_stock_details')
                    ->whereIn('id', $availableItems->pluck('id'))
                    ->update([
                        'status' => 'RESERVED',
                        'order_id' => $order->id
                    ]);

                // 5. Update Header Stok: Kurangi Qty dan Total Nilai Aset
                DB::table('product_stocks')
                    ->where('product_id', $item['product_id'])
                    ->decrement('stock', $item['quantity'], [
                        'total_value' => DB::raw("total_value - $totalValueToReduce")
                    ]);

                // 6. Catat Log Mutasi Barang untuk Audit
                DB::table('product_stock_logs')->insert([
                    'product_id' => $item['product_id'],
                    'qty_change' => -$item['quantity'],
                    'value_change' => -$totalValueToReduce,
                    'reference_type' => 'ORDER',
                    'reference_id' => $order->order_number,
                    'created_at' => now()
                ]);

                // 7. Cek sisa stok untuk Notifikasi Gudang
                $sisaStok = DB::table('product_stocks')->where('product_id', $item['product_id'])->value('stock');
                if ($sisaStok <= 10) {
                    event(new LowStockDetected($item['product_id'], $sisaStok));
                }
            }

            return $order;
        });
    }
    public function updateStatus($orderId, $status)
    {
        return Order::where('id', $orderId)->update(['status' => $status]);
    }

    public function handleStockOnStatusChange(Order $order, $newStatus)
    {
        if ($newStatus === 'COMPLETED') {
            // Barang resmi terjual
            DB::table('product_stock_details')
                ->where('order_id', $order->id)
                ->update(['status' => 'SOLD']);
        } elseif (in_array($newStatus, ['FAILED', 'CANCELLED'])) {
            // Transaksi batal, kembalikan barang ke rak gudang (AVAILABLE)
            $reservedItems = DB::table('product_stock_details')
                ->where('order_id', $order->id)
                ->where('status', 'RESERVED') // Pastikan hanya yang statusnya masih ter-booking
                ->get();

            if ($reservedItems->count() > 0) {
                // 1. Kembalikan status fisik barang menjadi AVAILABLE
                DB::table('product_stock_details')
                    ->where('order_id', $order->id)
                    ->update([
                        'status' => 'AVAILABLE',
                        'order_id' => null
                    ]);

                // 2. Kelompokkan berdasarkan product_id untuk update Header & Logs
                foreach ($reservedItems->groupBy('product_id') as $productId => $items) {
                    $qtyToReturn = $items->count();
                    $valueToReturn = $items->sum('unit_price'); // Hitung total harga yang kembali

                    // 3. PERBAIKAN: Kembalikan stock DAN total_value di tabel Header
                    DB::table('product_stocks')
                        ->where('product_id', $productId)
                        ->increment('stock', $qtyToReturn, [
                            'total_value' => DB::raw("total_value + $valueToReturn")
                        ]);

                    // 4. PERBAIKAN: Catat histori pengembalian barang di Logs
                    DB::table('product_stock_logs')->insert([
                        'product_id' => $productId,
                        'qty_change' => $qtyToReturn,    // Nilai positif karena barang masuk kembali
                        'value_change' => $valueToReturn, // Nilai positif karena aset kembali
                        'reference_type' => $newStatus,   // 'FAILED' atau 'CANCELLED'
                        'reference_id' => $order->order_number,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                }
            }
        }
    }

    public function handleStatusHistory(Order $order, $newStatus)
    {
        // Catat histori status setiap kali ada perubahan
        DB::table('order_status_histories')->insert([
            'order_id' => $order->id,
            'status' => $newStatus,
            'triggered_at' => now()
        ]);
    }
}
