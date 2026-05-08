<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OrderStatusNotification extends Mailable
{
    use Queueable, SerializesModels;

    public $order;
    public $status;

    public function __construct(Order $order, $status)
    {
        $this->order = $order;
        $this->status = $status;
    }

    public function build()
    {
        return $this->subject("Pembaruan Status Pesanan #{$this->order->order_number}")
            ->html("
                        <h1>Halo!</h1>
                        <p>Status pembayaran untuk pesanan Anda telah diperbarui menjadi: <strong>{$this->status}</strong>.</p>
                        <p>Total Transaksi: Rp " . number_format($this->order->total_amount, 0, ',', '.') . "</p>
                        <p>Terima kasih telah menggunakan layanan kami.</p>
                    ");
    }
}
