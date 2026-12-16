<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exports', function (Blueprint $table) {
            $table->dropIndex('idx_exports_filters_version');

            $table->foreignId('customer_id')->nullable()->after('created_to')->constrained();
            $table->foreignId('product_id')->nullable()->after('customer_id')->constrained();
            $table->foreignId('carrier_id')->nullable()->after('product_id')->constrained();

            $table->index(
                ['created_from', 'created_to', 'customer_id', 'product_id', 'carrier_id', 'data_version'],
                'idx_exports_filters_version',
            );
        });
    }

    public function down(): void
    {
        Schema::table('exports', function (Blueprint $table) {
            $table->dropIndex('idx_exports_filters_version');
            $table->dropConstrainedForeignId('customer_id');
            $table->dropConstrainedForeignId('product_id');
            $table->dropConstrainedForeignId('carrier_id');

            $table->index(['created_from', 'created_to', 'data_version'], 'idx_exports_filters_version');
        });
    }
};
