<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OrderPaymentNotification extends Mailable
{
    use Queueable, SerializesModels;

    public $order;
    public $paymentStatus;

    public function __construct(Order $order, $paymentStatus)
    {
        $this->order = $order;
        $this->paymentStatus = $paymentStatus;
    }

    public function build()
    {
        $subject = ($this->paymentStatus === 'SUCCESS')
            ? "Pembayaran Berhasil: Pesanan #{$this->order->order_number}"
            : "Pembayaran Gagal: Pesanan #{$this->order->order_number}";

        // Kita gunakan view sederhana bawaan Laravel agar cepat
        return $this->subject($subject)
            ->html("
                        <h3>Halo!</h3>
                        <p>Status pembayaran untuk pesanan <b>{$this->order->order_number}</b> Anda adalah: <strong>{$this->paymentStatus}</strong>.</p>
                        <p>Total Tagihan: Rp " . number_format($this->order->total_amount, 0, ',', '.') . "</p>
                        <br>
                        <p>Terima kasih telah berbelanja.</p>
                    ");
    }
}
