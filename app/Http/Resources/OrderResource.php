<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'status' => $this->status,
            'customer' => [
                'email' => $this->customer_email,
            ],
            'financials' => [
                'total_amount' => $this->total_amount,
                'shipping_cost' => $this->shipping_cost,
            ],
            'tracking' => [
                'courier' => strtoupper($this->shipping_courier),
                'receipt_number' => $this->tracking_number,
            ],
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            // Tampilkan relasi items jika di-load
            'items' => $this->whenLoaded('items')
        ];
    }
}
