<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('description');
            $table->foreignId('customer_id')->constrained();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('carrier_id')->constrained();
            $table->integer('quantity');
            $table->bigInteger('total');
            $table->timestamps();

            $table->index(['customer_id', 'id'], 'idx_orders_customer_id_id');
            $table->index('carrier_id', 'idx_orders_carrier_id');
            $table->index('created_at', 'idx_orders_created_at');
        });

        DB::statement('ALTER TABLE orders ADD CONSTRAINT orders_quantity_check CHECK (quantity >= 1)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
