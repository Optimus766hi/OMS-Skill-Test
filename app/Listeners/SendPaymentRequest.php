<?php

namespace App\Listeners;

use App\Events\OrderCreated;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class SendPaymentRequest implements ShouldQueue
{
    use InteractsWithQueue;

    public function handle(OrderCreated $event)
    {
        $order = $event->order;

        // Simulasi hit API Payment Gateway (Misal: Xendit) secara Asynchronous
        Log::info("Payment Request Generated for Order: {$order->order_number} with Amount: {$order->total_amount}");

        // Disini Anda bisa menambahkan logic hit API Xendit untuk create Invoice
    }
}
