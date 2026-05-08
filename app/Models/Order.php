<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'idempotency_key',
        'status',
        'total_amount',
        'weight',
        'shipping_cost',
        'shipping_courier',
        'origin_details',
        'destination_details',
        'tracking_number',
        'customer_email',
    ];

    // Relasi One-to-Many ke OrderItem
    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    // Generate Nomor Transaksi Terstruktur (Format: ORD-YYYYMMDD-0001)
    public static function generateNomorTransaksi()
    {
        $datePrefix = date('Ymd');
        $lastOrder = self::where('order_number', 'like', "ORD-{$datePrefix}-%")
            ->orderBy('id', 'desc')
            ->first();

        if (!$lastOrder) {
            return "ORD-{$datePrefix}-0001";
        }

        // Mengambil angka terakhir dan menambahkannya
        $lastSequence = (int) substr($lastOrder->order_number, -4);
        return "ORD-{$datePrefix}-" . str_pad($lastSequence + 1, 4, '0', STR_PAD_LEFT);
    }
}
