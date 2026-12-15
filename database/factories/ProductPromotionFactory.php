<?php
namespace Database\Factories;
use App\Models\Product;
use App\Models\ProductPromotion;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<ProductPromotion> */
class ProductPromotionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(), 'product_variant_id' => null,
            'name' => 'Ưu đãi mẫu', 'discount_type' => 'percentage', 'discount_value' => 15,
            'promotional_price' => null, 'status' => 'active',
            'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth(),
        ];
    }
    public function inactive(): static { return $this->state(fn () => ['status' => 'inactive']); }
}
