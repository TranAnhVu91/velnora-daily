<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupon_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_id')->constrained('coupons')->restrictOnDelete();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
            // One coupon redemption per order.
            $table->unique(['coupon_id', 'order_id'], 'uq_coupon_usage_order');
            $table->index(['user_id', 'coupon_id']);
        });

        Schema::create('product_promotions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->string('name');
            $table->string('discount_type', 32)->default('percentage')->index();
            $table->decimal('discount_value', 14, 2)->default(0);
            $table->decimal('promotional_price', 14, 2)->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
            $table->index(['product_id', 'status', 'starts_at', 'ends_at']);
        });

        Schema::create('product_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            // Nullable + unique: one review per purchased line, while many
            // reviews without an order line remain allowed (NULLs distinct).
            $table->foreignId('order_item_id')->nullable()->unique()->constrained('order_items')->nullOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->string('title')->nullable();
            $table->text('content')->nullable();
            $table->string('status', 32)->default('pending')->index();
            $table->boolean('is_verified_purchase')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['product_id', 'status']);
        });

        Schema::create('product_review_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_review_id')->constrained('product_reviews')->cascadeOnDelete();
            $table->string('image_path');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['product_review_id', 'sort_order']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE coupon_usages ADD CONSTRAINT chk_coupon_usages_discount CHECK (discount_amount >= 0)');
            DB::statement('ALTER TABLE product_promotions ADD CONSTRAINT chk_promotions_discount_value CHECK (discount_value >= 0)');
            DB::statement('ALTER TABLE product_promotions ADD CONSTRAINT chk_promotions_price CHECK (promotional_price IS NULL OR promotional_price >= 0)');
            DB::statement('ALTER TABLE product_reviews ADD CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_review_images');
        Schema::dropIfExists('product_reviews');
        Schema::dropIfExists('product_promotions');
        Schema::dropIfExists('coupon_usages');
    }
};
