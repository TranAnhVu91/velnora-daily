<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Orders are financial history: no soft deletes, FKs RESTRICT (except
 * user/coupon/method references which SET NULL so history survives).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 64)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('customer_name');
            $table->string('customer_email')->nullable()->index();
            $table->string('customer_phone', 20)->index();
            // Three independent status axes, plain strings (not DB enums).
            $table->string('order_status', 32)->default('pending')->index();
            $table->string('payment_status', 32)->default('unpaid')->index();
            $table->string('fulfillment_status', 32)->default('unfulfilled')->index();
            $table->string('currency', 3)->default('VND');
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('discount_total', 14, 2)->default(0);
            $table->decimal('shipping_fee', 14, 2)->default(0);
            $table->decimal('tax_total', 14, 2)->default(0);
            $table->decimal('grand_total', 14, 2)->default(0);
            $table->foreignId('coupon_id')->nullable()->constrained('coupons')->nullOnDelete();
            $table->string('coupon_code_snapshot', 64)->nullable();
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
            $table->foreignId('shipping_method_id')->nullable()->constrained('shipping_methods')->nullOnDelete();
            $table->text('customer_note')->nullable();
            $table->timestamp('placed_at')->nullable()->index();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
            $table->index(['order_status', 'created_at']);
            $table->index(['payment_status', 'created_at']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            // SET NULL: snapshots below keep the line readable after the
            // product/variant is removed from the catalog.
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->string('product_name_snapshot');
            $table->string('sku_snapshot', 100)->nullable();
            $table->string('color_name_snapshot', 100)->nullable();
            $table->string('size_name_snapshot', 50)->nullable();
            $table->string('image_snapshot')->nullable();
            $table->decimal('unit_price', 14, 2)->default(0);
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->decimal('line_total', 14, 2)->default(0);
            $table->timestamps();
            $table->index(['order_id', 'product_variant_id']);
        });

        Schema::create('order_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->string('type', 32)->default('shipping')->index();
            $table->string('recipient_name');
            $table->string('phone', 20);
            $table->string('email')->nullable();
            $table->string('province', 100);
            $table->string('district', 100)->nullable();
            $table->string('ward', 100)->nullable();
            $table->string('address_line');
            $table->string('postal_code', 20)->nullable();
            $table->string('country_code', 2)->default('VN');
            $table->timestamps();
            $table->unique(['order_id', 'type']);
        });

        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->string('status_type', 32)->default('order')->index();
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->text('note')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->index(['order_id', 'created_at']);
        });

        Schema::create('order_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note');
            $table->boolean('is_internal')->default(true);
            $table->timestamps();
            $table->index(['order_id', 'created_at']);
        });

        if (DB::getDriverName() === 'mysql') {
            foreach (['subtotal', 'discount_total', 'shipping_fee', 'tax_total', 'grand_total'] as $col) {
                DB::statement("ALTER TABLE orders ADD CONSTRAINT chk_orders_{$col} CHECK ({$col} >= 0)");
            }
            DB::statement('ALTER TABLE order_items ADD CONSTRAINT chk_order_items_quantity CHECK (quantity > 0)');
            DB::statement('ALTER TABLE order_items ADD CONSTRAINT chk_order_items_unit_price CHECK (unit_price >= 0)');
            DB::statement('ALTER TABLE order_items ADD CONSTRAINT chk_order_items_line_total CHECK (line_total >= 0)');
            DB::statement('ALTER TABLE order_items ADD CONSTRAINT chk_order_items_discount CHECK (discount_amount >= 0)');
            DB::statement('ALTER TABLE order_items ADD CONSTRAINT chk_order_items_tax CHECK (tax_amount >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_notes');
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('order_addresses');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
