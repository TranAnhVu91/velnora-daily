<?php
namespace Database\Factories;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<ProductImage> */
class ProductImageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(), 'product_variant_id' => null,
            'image_path' => fake()->randomElement(['/assets/p-shirt.jpg', '/assets/p-skirt.jpg', '/assets/p-blazer.jpg', '/assets/p-silk.jpg', '/assets/editorial.jpg']),
            'alt_text' => 'Ảnh sản phẩm thời trang nữ VELNORA DAILY',
            'sort_order' => fake()->numberBetween(1, 10), 'is_primary' => false,
        ];
    }
    public function primary(): static { return $this->state(fn () => ['is_primary' => true, 'sort_order' => 1]); }
}
