<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stocks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('item_id')
                ->constrained('items')
                ->restrictOnDelete();

            $table->foreignId('warehouse_location_id')
                ->constrained('warehouse_locations')
                ->restrictOnDelete();

            $table->unsignedInteger('quantity')->default(0);

            $table->timestamps();

            $table->unique(
                ['item_id', 'warehouse_location_id'],
                'stocks_item_location_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stocks');
    }
};
