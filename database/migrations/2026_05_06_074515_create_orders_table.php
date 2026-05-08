<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOrdersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->string('idempotency_key')->unique()->nullable(); // Mencegah double order
            $table->integer('weight')->nullable();
            $table->integer('origin_details')->nullable();
            $table->integer('destination_details')->nullable();
            $table->enum('status', [
                'CREATED',
                'PENDING_PAYMENT',
                'PAID',
                'PROCESSING',
                'SHIPPED',
                'COMPLETED',
                'FAILED',
                'CANCELLED'
            ])->default('CREATED');
            $table->decimal('total_amount', 15, 2);
            $table->decimal('shipping_cost', 15, 2)->default(0);
            $table->string('shipping_courier')->nullable();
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
        Schema::dropIfExists('orders');
    }
}
