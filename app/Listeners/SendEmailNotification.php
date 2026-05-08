<?php

namespace App\Listeners;

use App\Events\PaymentReceived;
use App\Models\Order;
use App\Mail\OrderStatusNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class SendEmailNotification implements ShouldQueue
{
    public function handle(PaymentReceived $event)
    {
        // Mencari data order berdasarkan ID dari event
        $order = Order::find($event->orderId);

        if ($order && $order->customer_email) {
            try {
                // Mengirim email ke alamat yang tersimpan di database
                Mail::to($order->customer_email)->send(new OrderStatusNotification($order, $event->paymentStatus));

                Log::info("Email notifikasi berhasil dikirim ke Mailtrap: {$order->customer_email}");
            } catch (\Exception $e) {
                Log::error("Gagal mengirim email ke Mailtrap: " . $e->getMessage());
            }
        }
    }
}
