<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('asset_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('period_id')->constrained('periods')->restrictOnDelete()->restrictOnUpdate();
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

            $table->enum('verification_status', ['reference', 'unverified', 'verified', 'date_missing'])
                ->default('unverified');
            $table->date('verification_date')->nullable();
            $table->string('inspector_name_source', 255)->nullable();

            $table->string('source_sheet', 50)->nullable();
            $table->unsignedInteger('source_row')->nullable();
            $table->char('source_file_hash', 64)->nullable();
            $table->json('source_payload')->nullable();

            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at', 6)->nullable();

            $table->unique(['asset_id', 'period_id'], 'uk_asset_records_asset_period');
            $table->unique(
                ['period_id', 'source_file_hash', 'source_sheet', 'source_row'],
                'uk_asset_records_source_row'
            );

            $table->index(['period_id', 'verification_status'], 'idx_ar_period_verification');
            $table->index(['period_id', 'location_id'], 'idx_ar_period_location');
            $table->index(['period_id', 'condition'], 'idx_ar_period_condition');
            $table->index(['period_id', 'category_id'], 'idx_ar_period_category');
        });

        DB::statement('ALTER TABLE asset_records ADD CONSTRAINT chk_ar_quantity_nonneg CHECK (quantity IS NULL OR quantity >= 0)');
        DB::statement('ALTER TABLE asset_records ADD CONSTRAINT chk_ar_price_nonneg CHECK (acquisition_price IS NULL OR acquisition_price >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_records');
    }
};
