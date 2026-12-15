<?php
namespace Database\Factories;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;
/** Snapshot tự đồng bộ từ biến thể khi chưa được truyền rõ. @extends Factory<OrderItem> */
class OrderItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(), 'product_id' => null,
            'product_variant_id' => ProductVariant::factory(),
            'product_name_snapshot' => 'Sản phẩm mẫu', 'sku_snapshot' => null,
            'color_name_snapshot' => null, 'size_name_snapshot' => null, 'image_snapshot' => null,
            'unit_price' => 0, 'quantity' => 1, 'discount_amount' => 0, 'tax_amount' => 0, 'line_total' => 0,
        ];
    }
    public function configure(): static
    {
        return $this->afterMaking(function (OrderItem $item) {
            if ($item->product_variant_id) {
                $variant = ProductVariant::with(['product.images', 'color', 'size'])->find($item->product_variant_id);
                if ($variant) {
                    $item->product_id ??= $variant->product_id;
                    if ($item->product_name_snapshot === 'Sản phẩm mẫu') { $item->product_name_snapshot = $variant->product->name; }
                    $item->sku_snapshot ??= $variant->sku;
                    $item->color_name_snapshot ??= $variant->color?->name;
                    $item->size_name_snapshot ??= $variant->size?->name;
                    $item->image_snapshot ??= $variant->product->images->firstWhere('is_primary', true)?->image_path
                        ?? $variant->product->images->first()?->image_path;
                    if ((float) $item->unit_price <= 0) { $item->unit_price = $variant->effectivePrice(); }
                }
            }
            if ((float) $item->line_total <= 0) {
                $item->line_total = bcsub(bcadd(bcmul((string) $item->unit_price, (string) $item->quantity, 2), (string) $item->tax_amount, 2), (string) $item->discount_amount, 2);
            }
        });
    }
}
