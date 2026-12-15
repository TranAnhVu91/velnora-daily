<?php

namespace Tests\Feature\Database;

use App\Models\Inventory;
use App\Models\ProductVariant;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProductVariantTest extends DatabaseTestCase
{
    public function test_schema_runs_on_mysql_test_database_with_all_tables(): void
    {
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('fashion_store_test', DB::connection()->getDatabaseName());

        // 47 bảng domain + 9 bảng hệ thống (users, password_reset_tokens, sessions,
        // cache, cache_locks, jobs, job_batches, failed_jobs, personal_access_tokens Sanctum).
        $tables = collect(DB::select('SHOW TABLES'))->map(fn ($row) => array_values((array) $row)[0]);
        $this->assertCount(56, $tables);
        foreach (['products', 'product_variants', 'inventory', 'orders', 'order_items',
            'payments', 'payment_transactions', 'coupons', 'coupon_usages',
            'product_reviews', 'roles', 'permissions', 'carts', 'cart_items'] as $table) {
            $this->assertTrue($tables->contains($table), "Thiếu bảng {$table}");
        }

        // Schema thật dùng products.price / product_variants.price.
        $this->assertTrue(Schema::hasColumn('products', 'price'));
        $this->assertTrue(Schema::hasColumn('product_variants', 'price'));
        $this->assertFalse(Schema::hasColumn('products', 'base_price'));
        $this->assertFalse(Schema::hasColumn('product_variants', 'price_override'));

        // Cột generated: quantity_available, color_key, size_key.
        $generated = collect(DB::select(
            "SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND EXTRA LIKE '%GENERATED%'"
        ))->map(fn ($r) => $r->TABLE_NAME.'.'.$r->COLUMN_NAME);
        $this->assertTrue($generated->contains('inventory.quantity_available'));
        $this->assertTrue($generated->contains('product_variants.color_key'));
        $this->assertTrue($generated->contains('product_variants.size_key'));
    }

    public function test_product_with_color_size_variants_and_relationships(): void
    {
        $warehouse = $this->makeWarehouse();
        $product = $this->makeProduct(['price' => 1990000]);
        $beige = $this->makeColor('Beige');
        $brown = $this->makeColor('Nâu đất');
        $s = $this->makeSize('S');
        $m = $this->makeSize('M');

        $variants = collect();
        foreach ([$beige, $brown] as $color) {
            foreach ([$s, $m] as $size) {
                $variant = $this->makeVariant($product, $color, $size, ['price' => 1990000]);
                $this->stock($variant, $warehouse, 8);
                $variants->push($variant);
            }
        }

        $this->assertCount(4, $product->fresh()->variants);
        $this->assertSame(4, $variants->pluck('sku')->unique()->count(), 'Mỗi biến thể một SKU riêng');

        $first = $variants->first()->fresh(['product', 'color', 'size', 'inventory']);
        $this->assertSame($product->id, $first->product->id);
        $this->assertSame('Beige', $first->color->name);
        $this->assertSame('S', $first->size->name);
        $this->assertCount(1, $first->inventory);
        $this->assertSame(8, $first->inventory->first()->quantity_on_hand);
        $this->assertSame(8, $first->inventory->first()->quantity_available);
        $this->assertSame($warehouse->id, $first->inventory->first()->warehouse->id);
        $this->assertSame('1990000.00', $first->effectivePrice());
    }

    public function test_variant_price_zero_falls_back_to_product_price(): void
    {
        $product = $this->makeProduct(['price' => 890000]);
        $variant = $this->makeVariant($product, $this->makeColor(), $this->makeSize(), ['price' => 0]);

        $this->assertSame('890000.00', $variant->fresh('product')->effectivePrice());
    }

    public function test_duplicate_variant_sku_is_rejected(): void
    {
        $product = $this->makeProduct();
        $this->makeVariant($product, $this->makeColor(), $this->makeSize(), ['sku' => 'VDN-DUP-SKU']);

        $this->expectException(QueryException::class);
        $this->makeVariant($product, $this->makeColor('Đen'), $this->makeSize('L'), ['sku' => 'VDN-DUP-SKU']);
    }

    public function test_duplicate_color_size_combination_is_rejected(): void
    {
        $product = $this->makeProduct();
        $color = $this->makeColor();
        $size = $this->makeSize();
        $this->makeVariant($product, $color, $size);

        $this->expectException(QueryException::class);
        // SKU khác nhưng cùng tổ hợp product + color + size.
        $this->makeVariant($product, $color, $size);
    }

    public function test_duplicate_variant_combination_with_null_color_and_size_is_rejected(): void
    {
        $product = $this->makeProduct();
        $this->makeVariant($product, null, null, ['sku' => 'VDN-NULL-1']);

        // UNIQUE thường không chặn NULL trùng; color_key/size_key generated phải chặn.
        try {
            $this->makeVariant($product, null, null, ['sku' => 'VDN-NULL-2']);
            $this->fail('Tổ hợp variant null/null trùng phải bị chặn');
        } catch (QueryException) {
            $this->assertSame(1, ProductVariant::where('product_id', $product->id)->count());
        }

        // Null một chiều cũng bị chặn.
        $color = $this->makeColor();
        $this->makeVariant($product, $color, null, ['sku' => 'VDN-NULL-3']);
        $this->expectException(QueryException::class);
        $this->makeVariant($product, $color, null, ['sku' => 'VDN-NULL-4']);
    }

    public function test_inventory_available_is_generated_and_reserved_cannot_exceed_on_hand(): void
    {
        ['warehouse' => $warehouse, 'variant' => $variant] = $this->sellableVariant(stock: 10);
        $inventory = $this->freshInventory($variant, $warehouse);
        $inventory->update(['quantity_reserved' => 4]);
        $this->assertSame(6, $inventory->fresh()->quantity_available);

        // CHECK reserved <= on_hand.
        $this->expectException(QueryException::class);
        DB::table('inventory')->where('id', $inventory->id)->update(['quantity_reserved' => 11]);
    }

    public function test_negative_price_is_rejected_by_check_constraint(): void
    {
        $this->expectException(QueryException::class);
        DB::table('products')->insert([
            'name' => 'Giá âm', 'slug' => 'gia-am-test', 'price' => -1,
            'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
