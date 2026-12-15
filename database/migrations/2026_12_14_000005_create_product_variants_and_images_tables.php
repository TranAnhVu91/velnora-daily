<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('color_id')->nullable()->constrained('colors')->restrictOnDelete();
            $table->foreignId('size_id')->nullable()->constrained('sizes')->restrictOnDelete();
            $table->string('sku', 100)->unique();
            $table->string('barcode', 100)->nullable()->unique();
            $table->decimal('price', 14, 2)->default(0);
            $table->decimal('compare_at_price', 14, 2)->nullable();
            $table->decimal('cost_price', 14, 2)->nullable();
            $table->unsignedInteger('weight_grams')->nullable();
            $table->string('status', 32)->default('active')->index();
            // Generated keys: plain UNIQUE(product_id,color_id,size_id) would NOT
            // reject duplicates when color/size are NULL (NULLs never compare
            // equal), so collapse NULL to 0 and unique on the generated keys.
            $table->unsignedBigInteger('color_key')->storedAs('(COALESCE(color_id, 0))');
            $table->unsignedBigInteger('size_key')->storedAs('(COALESCE(size_id, 0))');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['product_id', 'color_key', 'size_key'], 'uq_variant_product_color_size');
            $table->index(['product_id', 'status']);
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->string('image_path');
            $table->string('alt_text')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
            $table->index(['product_id', 'sort_order']);
            $table->index(['product_variant_id', 'sort_order']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE product_variants ADD CONSTRAINT chk_variants_price CHECK (price >= 0)');
            DB::statement('ALTER TABLE product_variants ADD CONSTRAINT chk_variants_compare_price CHECK (compare_at_price IS NULL OR compare_at_price >= 0)');
            DB::statement('ALTER TABLE product_variants ADD CONSTRAINT chk_variants_cost_price CHECK (cost_price IS NULL OR cost_price >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('product_variants');
    }
};
