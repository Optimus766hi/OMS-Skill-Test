<?php

namespace App\Listeners;

use App\Events\LowStockDetected;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class SendLowStockEmail implements ShouldQueue
{
    use InteractsWithQueue;

    public function handle(LowStockDetected $event)
    {
        $pesan = "PERINGATAN SISTEM: Stok untuk Product ID {$event->productId} saat ini tersisa {$event->remainingStock} unit. Mohon segera lakukan pemesanan ulang (Restock) ke Supplier.";

        Log::warning("LOW STOCK ALERT: Product ID {$event->productId} sisa {$event->remainingStock}");

        try {
            Mail::raw($pesan, function ($mail) use ($event) {
                // Email tujuan tim gudang / purchasing
                $mail->to('nidaime.kakashi2yahoo.com@gmail.com')
                    ->subject("URGENT: Stok Menipis - Product ID {$event->productId}");
            });
            Log::info("Email Peringatan Stok berhasil dikirim ke gudang.");
        } catch (\Exception $e) {
            Log::error("Gagal mengirim email peringatan stok: " . $e->getMessage());
        }
    }
}
