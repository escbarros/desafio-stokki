<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('exports', function (Blueprint $table) {
            $table->id();
            $table->date('created_from')->nullable();
            $table->date('created_to')->nullable();
            $table->bigInteger('data_version');
            $table->string('status', 20);
            $table->string('s3_key')->nullable();
            $table->integer('rows_count')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
            $table->timestamp('finished_at')->nullable();

            $table->index(['created_from', 'created_to', 'data_version'], 'idx_exports_filters_version');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exports');
    }
};
