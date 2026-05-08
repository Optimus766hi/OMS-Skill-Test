<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LowStockDetected
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $productId;
    public $remainingStock;

    public function __construct($productId, $remainingStock)
    {
        $this->productId = $productId;
        $this->remainingStock = $remainingStock;
    }

    public function broadcastOn()
    {
        return new PrivateChannel('channel-name');
    }
}
