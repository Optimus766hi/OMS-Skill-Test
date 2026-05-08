<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProductStockDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('product_stock_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id'); // Relasi ke ID produk dari FakeStoreAPI
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete(); // Siapa yang mem-booking?
            $table->string('item_code')->unique(); // Kode unik per fisik barang, misal: PRD-1-0001
            $table->enum('status', ['AVAILABLE', 'RESERVED', 'SOLD'])->default('AVAILABLE');
            $table->timestamp('purchased_in_at')->useCurrent(); // Kapan barang ini dibeli/masuk gudang
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('product_stock_details');
    }
}
