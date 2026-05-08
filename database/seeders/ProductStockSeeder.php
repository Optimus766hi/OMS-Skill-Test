<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ProductStockSeeder extends Seeder
{
    public function run()
    {
        $now = Carbon::now();
        $qty = 50; // Kuantitas tetap 50 untuk setiap produk

        // Memetakan Product ID dengan Harga Satuan (Unit Price) yang berbeda-beda
        $products = [
            1 => 1000000, // Product ID 1: Rp 1.000.000
            2 => 1500000, // Product ID 2: Rp 1.500.000
            3 => 2000000, // Product ID 3: Rp 2.000.000
            4 => 2500000, // Product ID 4: Rp 2.500.000
            5 => 3000000, // Product ID 5: Rp 3.000.000
        ];

        foreach ($products as $productId => $pricePerUnit) {
            // 1. Insert/Update Tabel Header (product_stocks)
            // Sistem otomatis mengkalkulasi total_value (50 unit * harga satuan)
            DB::table('product_stocks')->updateOrInsert(
                ['product_id' => $productId],
                [
                    'stock' => $qty,
                    'total_value' => $qty * $pricePerUnit,
                    'created_at' => $now,
                    'updated_at' => $now
                ]
            );

            // 2. Siapkan array untuk menampung 50 baris detail per produk
            $details = [];
            for ($i = 1; $i <= $qty; $i++) {
                $details[] = [
                    'product_id' => $productId,
                    'order_id' => null, // Karena masih baru, belum ada yang pesan
                    // Format item_code: PRD-{ID_PRODUK}-{NOMOR_URUT_0001}
                    'item_code' => 'PRD-' . $productId . '-' . str_pad($i, 4, '0', STR_PAD_LEFT),
                    'unit_price' => $pricePerUnit, // Masukkan harga satuan ke detail
                    'status' => 'AVAILABLE',
                    'purchased_in_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            // 3. Insert massal (Bulk Insert) 50 baris sekaligus ke database
            DB::table('product_stock_details')->insert($details);
        }

        $this->command->info('Berhasil! 50 unit stok untuk masing-masing Product ID 1-5 dengan harga berbeda telah ditambahkan.');
    }
}
