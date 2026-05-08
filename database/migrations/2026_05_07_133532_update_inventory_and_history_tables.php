<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateInventoryAndHistoryTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // 1. Update Tabel Product Stocks (Header)
        Schema::table('product_stocks', function (Blueprint $table) {
            $table->decimal('total_value', 15, 2)->default(0)->after('stock');
        });

        // 2. Update Tabel Product Stock Details (Detail)
        Schema::table('product_stock_details', function (Blueprint $table) {
            $table->decimal('unit_price', 15, 2)->default(0)->after('item_code');
        });

        // 3. Tabel Riwayat Pergerakan Stok (Audit Trail)
        Schema::create('product_stock_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->integer('qty_change'); // Positif untuk masuk, negatif untuk keluar
            $table->decimal('value_change', 15, 2);
            $table->string('reference_type'); // 'ORDER', 'ADJUSTMENT', 'PURCHASE'
            $table->string('reference_id');   // Nomor Order atau ID Transaksi
            $table->timestamps();
        });

        // 4. Tabel Riwayat Status Pesanan (Order Milestone)
        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->onDelete('cascade');
            $table->string('status');
            $table->timestamp('triggered_at');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        //
    }
}
