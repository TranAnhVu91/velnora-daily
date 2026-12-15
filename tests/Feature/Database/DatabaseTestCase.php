<?php

namespace Tests\Feature\Database;

use App\Models\Color;
use App\Models\Inventory;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\Warehouse;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Base cho test database: chạy trên MySQL thật, database riêng
 * fashion_store_test (phpunit.xml), RefreshDatabase migrate:fresh một lần
 * rồi bọc mỗi test trong transaction rollback — DB dev fashion_store
 * không bao giờ bị đụng tới. Guard dưới đây fail cứng nếu cấu hình sai.
 */
abstract class DatabaseTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $database = DB::connection()->getDatabaseName();
        if ($database !== 'fashion_store_test') {
            $this->fail("Test database phải là fashion_store_test, đang là '{$database}'. Dừng để không phá dữ liệu dev.");
        }
    }

    protected function makeWarehouse(bool $default = true): Warehouse
    {
        return Warehouse::create([
            'name' => 'Kho test',
            'code' => 'KHO-TEST-'.Str::upper(Str::random(6)),
            'status' => 'active',
            'is_default' => $default,
        ]);
    }

    protected function makeColor(string $name = 'Beige'): Color
    {
        return Color::create([
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'hex_code' => '#D8C7B4',
            'is_active' => true,
        ]);
    }

    protected function makeSize(string $code = 'M'): Size
    {
        return Size::create([
            'name' => $code,
            'code' => $code.'-'.Str::upper(Str::random(4)),
            'is_active' => true,
        ]);
    }

    protected function makeProduct(array $overrides = []): Product
    {
        return Product::create(array_merge([
            'name' => 'Áo Khoác Trench Dáng Dài',
            'slug' => 'ao-khoac-trench-'.Str::lower(Str::random(8)),
            'sku' => 'VDN-'.Str::upper(Str::random(8)),
            'material' => 'Cotton pha',
            'price' => 1000000,
            'compare_at_price' => 1200000,
            'status' => 'active',
            'published_at' => now()->subDay(),
        ], $overrides));
    }

    protected function makeVariant(Product $product, ?Color $color = null, ?Size $size = null, array $overrides = []): ProductVariant
    {
        return ProductVariant::create(array_merge([
            'product_id' => $product->id,
            'color_id' => $color?->id,
            'size_id' => $size?->id,
            'sku' => 'VDN-VAR-'.Str::upper(Str::random(10)),
            'price' => 1000000,
            'status' => 'active',
        ], $overrides));
    }

    protected function stock(ProductVariant $variant, Warehouse $warehouse, int $onHand, int $reserved = 0): Inventory
    {
        return Inventory::create([
            'product_variant_id' => $variant->id,
            'warehouse_id' => $warehouse->id,
            'quantity_on_hand' => $onHand,
            'quantity_reserved' => $reserved,
            'reorder_point' => 0,
        ]);
    }

    /** Sản phẩm + 1 biến thể Beige/M + tồn kho, sẵn sàng đặt đơn. */
    protected function sellableVariant(int $stock = 10, int $variantPrice = 1000000, ?Warehouse $warehouse = null): array
    {
        $warehouse ??= $this->makeWarehouse();
        $product = $this->makeProduct(['price' => $variantPrice]);
        $variant = $this->makeVariant($product, $this->makeColor(), $this->makeSize(), ['price' => $variantPrice]);
        $inventory = $this->stock($variant, $warehouse, $stock);

        return compact('warehouse', 'product', 'variant', 'inventory');
    }

    protected function makePaymentMethod(string $code = 'cod', ?string $gateway = null): PaymentMethod
    {
        return PaymentMethod::create([
            'code' => $code.'-'.Str::lower(Str::random(6)),
            'name' => 'Phương thức test '.$code,
            'gateway' => $gateway,
            'is_active' => true,
        ]);
    }

    protected function orderPayload(ProductVariant $variant, int $quantity = 1, array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'Nguyễn Thị Mai Anh',
            'customer_phone' => '0912000001',
            'customer_email' => 'khach@example.com',
            'items' => [['product_variant_id' => $variant->id, 'quantity' => $quantity]],
            'shipping_fee' => 35000,
            'shipping_address' => [
                'recipient_name' => 'Nguyễn Thị Mai Anh',
                'phone' => '0912000001',
                'province' => 'Hà Nội',
                'district' => 'Quận Cầu Giấy',
                'ward' => 'Phường Dịch Vọng',
                'address_line' => 'Số 12, đường Xuân Thủy',
            ],
        ], $overrides);
    }

    protected function placeOrder(ProductVariant $variant, int $quantity = 1, array $overrides = [])
    {
        return app(OrderService::class)->placeOrder($this->orderPayload($variant, $quantity, $overrides));
    }

    protected function freshInventory(ProductVariant $variant, Warehouse $warehouse): Inventory
    {
        return Inventory::where('product_variant_id', $variant->id)
            ->where('warehouse_id', $warehouse->id)
            ->firstOrFail();
    }
}
