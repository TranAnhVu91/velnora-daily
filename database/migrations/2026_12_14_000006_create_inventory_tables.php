<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 50)->unique();
            $table->string('address')->nullable();
            $table->string('province', 100)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('inventory', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            // Three stock layers: on_hand (physical), reserved (held for
            // orders), available = generated, never written directly.
            $table->unsignedInteger('quantity_on_hand')->default(0);
            $table->unsignedInteger('quantity_reserved')->default(0);
            $table->integer('quantity_available')->storedAs('(CAST(quantity_on_hand AS SIGNED) - CAST(quantity_reserved AS SIGNED))');
            $table->unsignedInteger('reorder_point')->default(0);
            $table->timestamps();
            $table->unique(['product_variant_id', 'warehouse_id'], 'uq_inventory_variant_warehouse');
        });

        // Immutable ledger: created_at only, no updated_at, no soft deletes.
        Schema::create('inventory_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->string('transaction_type', 64)->index();
            $table->integer('quantity_change');
            $table->unsignedInteger('quantity_before');
            $table->unsignedInteger('quantity_after');
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->index(['product_variant_id', 'created_at']);
            $table->index(['reference_type', 'reference_id']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE inventory ADD CONSTRAINT chk_inventory_on_hand CHECK (quantity_on_hand >= 0)');
            DB::statement('ALTER TABLE inventory ADD CONSTRAINT chk_inventory_reserved CHECK (quantity_reserved >= 0 AND quantity_reserved <= quantity_on_hand)');
            DB::statement('ALTER TABLE inventory_transactions ADD CONSTRAINT chk_inv_tx_before CHECK (quantity_before >= 0)');
            DB::statement('ALTER TABLE inventory_transactions ADD CONSTRAINT chk_inv_tx_after CHECK (quantity_after >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_transactions');
        Schema::dropIfExists('inventory');
        Schema::dropIfExists('warehouses');
    }
};
