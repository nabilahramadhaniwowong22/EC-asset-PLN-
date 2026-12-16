<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('stock_opnames', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('period_id')->constrained('periods')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('inspector_id')->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('validator_id')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();

            $table->enum('submission_type', ['inspection', 'new_asset'])->default('inspection');
            $table->string('proposed_barcode', 50)->nullable();

            $table->foreignId('category_id')->nullable()->constrained('categories')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('location_id')->nullable()->constrained('locations')->restrictOnDelete()->restrictOnUpdate();

            $table->string('location_name', 255)->nullable();
            $table->string('old_inventory_number', 100)->nullable();
            $table->string('description', 255);
            $table->string('type_brand', 255)->nullable();
            $table->text('specification_serial')->nullable();
            $table->string('unit', 30)->nullable();
            $table->decimal('quantity', 12, 3)->nullable();
            $table->unsignedSmallInteger('acquisition_year')->nullable();
            $table->decimal('acquisition_price', 18, 2)->nullable();
            $table->boolean('price_confirmed')->default(false);

            $table->string('sub_location', 255)->nullable();
            $table->string('condition', 50)->nullable();
            $table->string('usage_status', 50)->nullable();
            $table->string('pic', 255)->nullable();
            $table->text('document_reference')->nullable();
            $table->text('notes')->nullable();

            $table->date('inspection_date');
            $table->enum('approval_status', ['pending', 'revision', 'approved'])->default('pending');
            $table->dateTime('approved_at')->nullable();
            $table->text('revision_notes')->nullable();
            $table->dateTime('submitted_at');
            $table->timestamp('base_record_updated_at', 6)->nullable();

            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at', 6)->nullable();

            $table->index(['period_id', 'approval_status'], 'idx_so_period_approval');
            $table->index(['asset_id', 'period_id', 'approval_status'], 'idx_so_asset_period_approval');
            $table->index(['inspector_id', 'approval_status'], 'idx_so_inspector_approval');
        });

        DB::statement('ALTER TABLE stock_opnames ADD CONSTRAINT chk_so_quantity_nonneg CHECK (quantity IS NULL OR quantity >= 0)');
        DB::statement('ALTER TABLE stock_opnames ADD CONSTRAINT chk_so_price_nonneg CHECK (acquisition_price IS NULL OR acquisition_price >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_opnames');
    }
};
