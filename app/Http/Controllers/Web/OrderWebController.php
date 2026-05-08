<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Repositories\OrderRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderWebController extends Controller
{
    // READ: Tampilkan daftar pesanan
    public function index()
    {
        $orders = Order::orderBy('created_at', 'desc')->paginate(10);
        return view('orders.index', compact('orders'));
    }

    // READ: Tampilkan detail pesanan
    public function show($id)
    {
        $order = Order::with('items')->findOrFail($id);

        // Definisikan daftar status untuk dropdown lifecycle
        $lifecycleStatuses = [
            'CREATED',
            'PENDING_PAYMENT',
            'PAID',
            'PROCESSING',
            'SHIPPED',
            'COMPLETED',
            'FAILED',
            'CANCELLED'
        ];

        return view('orders.show', compact('order', 'lifecycleStatuses'));
    }

    // UPDATE: Perbarui status berdasarkan Lifecycle[cite: 2]
    public function updateStatus(Request $request, $id, OrderRepository $orderRepo)
    {
        $request->validate([
            'status' => 'required|in:CREATED,PENDING_PAYMENT,PAID,PROCESSING,SHIPPED,COMPLETED,FAILED,CANCELLED',
            'tracking_number' => 'nullable|string|max:255'
        ]);

        $order = Order::findOrFail($id);

        // PERBAIKAN: Tambahkan 'FAILED' ke dalam daftar status terminal
        if (in_array($order->status, ['COMPLETED', 'CANCELLED', 'FAILED'])) {
            return back()->with('error', 'Pesanan yang sudah berada di status akhir (Selesai, Batal, atau Gagal) tidak dapat diubah kembali.');
        }

        // AWAL TRANSAKSI
        DB::transaction(function () use ($request, $order, $orderRepo) {
            $newStatus = $request->status;

            // Update status dan nomor resi
            $order->update([
                'status' => $newStatus,
                'tracking_number' => $request->tracking_number ?? $order->tracking_number
            ]);

            // Jalankan logika stok dan histori
            $orderRepo->handleStockOnStatusChange($order, $newStatus);
            $orderRepo->handleStatusHistory($order, $newStatus);
        });
        // AKHIR TRANSAKSI

        return redirect()->route('orders.show', $id)
            ->with('success', "Status pesanan #{$order->order_number} berhasil diperbarui.");
    }

    // DELETE / CANCEL: Pembatalan pesanan (Soft approach)[cite: 2]
    public function destroy($id)
    {
        $order = Order::findOrFail($id);

        if (in_array($order->status, ['COMPLETED', 'CANCELLED', 'FAILED'])) {
            return back()->with('error', 'Pesanan ini sudah diproses dan tidak dapat dibatalkan lagi.');
        }

        // AWAL TRANSAKSI
        DB::transaction(function () use ($order) {
            $order->update(['status' => 'CANCELLED']);

            app(OrderRepository::class)->handleStockOnStatusChange($order, 'CANCELLED');
            app(OrderRepository::class)->handleStatusHistory($order, 'CANCELLED');
        });

        return redirect()->route('orders.index')->with('success', 'Pesanan berhasil dibatalkan.');
    }
}
