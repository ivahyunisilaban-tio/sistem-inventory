<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_opname_details', function (Blueprint $table) {
            $table->id();

            $table->foreignId('stock_opname_id')
                ->constrained('stock_opnames')
                ->cascadeOnDelete();

            $table->foreignId('item_id')
                ->constrained('items')
                ->restrictOnDelete();

            $table->foreignId('warehouse_location_id')
                ->constrained('warehouse_locations')
                ->restrictOnDelete();

            $table->unsignedInteger('system_quantity')->default(0);
            $table->unsignedInteger('physical_quantity')->default(0);
            $table->integer('difference')->default(0);

            $table->timestamps();

            $table->unique([
                'stock_opname_id',
                'item_id',
                'warehouse_location_id'
            ], 'stock_opname_item_location_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_opname_details');
    }
};
