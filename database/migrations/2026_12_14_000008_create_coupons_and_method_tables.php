<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Coupons + payment/shipping methods are created before orders so orders
 * can hold FKs to them. Coupon usages / promotions come after orders.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('name')->nullable();
            $table->text('description')->nullable();
            $table->string('discount_type', 32)->default('percentage')->index();
            $table->decimal('discount_value', 14, 2)->default(0);
            $table->decimal('min_order_amount', 14, 2)->nullable();
            $table->decimal('max_discount_amount', 14, 2)->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('usage_limit_per_user')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->string('status', 32)->default('active')->index();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'starts_at', 'expires_at']);
        });

        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('gateway', 64)->nullable()->index();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->json('config')->nullable();
            $table->timestamps();
        });

        Schema::create('shipping_methods', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('carrier', 64)->nullable()->index();
            $table->decimal('base_fee', 14, 2)->default(0);
            $table->decimal('free_shipping_threshold', 14, 2)->nullable();
            $table->unsignedInteger('estimated_days_min')->nullable();
            $table->unsignedInteger('estimated_days_max')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE coupons ADD CONSTRAINT chk_coupons_discount_value CHECK (discount_value >= 0)');
            DB::statement('ALTER TABLE coupons ADD CONSTRAINT chk_coupons_min_order CHECK (min_order_amount IS NULL OR min_order_amount >= 0)');
            DB::statement('ALTER TABLE coupons ADD CONSTRAINT chk_coupons_max_discount CHECK (max_discount_amount IS NULL OR max_discount_amount >= 0)');
            DB::statement('ALTER TABLE shipping_methods ADD CONSTRAINT chk_shipping_base_fee CHECK (base_fee >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_methods');
        Schema::dropIfExists('payment_methods');
        Schema::dropIfExists('coupons');
    }
};
