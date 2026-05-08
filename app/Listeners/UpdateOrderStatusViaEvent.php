<?php

namespace App\Listeners;

use App\Events\PaymentReceived;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use App\Models\Order;
use App\Repositories\OrderRepository;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class UpdateOrderStatusViaEvent
{
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     *
     * @param  \App\Events\PaymentReceived  $event
     * @return void
     */
    public function handle(PaymentReceived $event)
    {
        $order = Order::find($event->orderId);
        if (!$order) return;
        if (in_array($order->status, ['COMPLETED', 'CANCELLED'])) return;

        $newStatus = ($event->paymentStatus === 'SUCCESS') ? 'PAID' : 'FAILED';

        DB::transaction(function () use ($order, $newStatus) {
            $order->update(['status' => $newStatus]);
            app(OrderRepository::class)->handleStockOnStatusChange($order, $newStatus);
            app(OrderRepository::class)->handleStatusHistory($order, $newStatus);
        });
    }
}
