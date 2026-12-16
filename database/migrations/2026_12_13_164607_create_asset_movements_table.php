<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('asset_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('stock_opname_id')->unique()->constrained('stock_opnames')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('from_location_id')->nullable()->constrained('locations')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('to_location_id')->constrained('locations')->restrictOnDelete()->restrictOnUpdate();

            $table->date('movement_date');
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['asset_id', 'movement_date'], 'idx_am_asset_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_movements');
    }
};
