<?php
namespace Database\Factories;
use App\Models\Color;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** @extends Factory<ProductVariant> */
class ProductVariantFactory extends Factory
{
    public function definition(): array
    {
        $price = fake()->numberBetween(39, 320) * 10000;
        return [
            'product_id' => Product::factory(), 'color_id' => Color::factory(), 'size_id' => Size::factory(),
            'sku' => 'VDN-'.strtoupper(Str::random(10)), 'barcode' => null,
            'price' => $price, 'compare_at_price' => null, 'cost_price' => (int) round($price * 0.5),
            'weight_grams' => fake()->numberBetween(120, 900), 'status' => 'active',
        ];
    }
    public function inactive(): static { return $this->state(fn () => ['status' => 'inactive']); }
    /** Giá 0 = lấy giá sản phẩm (effectivePrice). */
    public function priceFromProduct(): static { return $this->state(fn () => ['price' => 0]); }
    public function onSale(): static
    {
        return $this->state(fn (array $a) => ['compare_at_price' => (int) round(((int) $a['price']) * 1.25 / 10000) * 10000]);
    }
}
