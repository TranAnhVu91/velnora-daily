<?php
namespace Database\Factories;
use App\Models\Brand;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->randomElement(['Áo sơ mi lụa', 'Đầm midi tối giản', 'Chân váy xếp ly', 'Quần ống rộng', 'Áo khoác dáng dài', 'Váy hai dây']).' '.Str::upper(Str::random(4));
        $price = fake()->numberBetween(39, 320) * 10000;
        return [
            'brand_id' => Brand::factory(), 'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'sku' => 'VDN-'.strtoupper(Str::random(8)),
            'short_description' => $name.' — thiết kế tinh giản, dễ ứng dụng mỗi ngày.',
            'description' => $name.' thuộc dòng thời trang nữ Minimalist Luxury: phom dáng thanh lịch, màu trung tính, dễ phối đồ đi làm và đi chơi.',
            'material' => fake()->randomElement(['Cotton pha', 'Linen', 'Len pha', 'Lụa pha', 'Viscose pha']),
            'care_instructions' => 'Giặt nhẹ ở nhiệt độ thấp, không tẩy, phơi trong bóng râm, ủi ở nhiệt độ vừa.',
            'price' => $price, 'compare_at_price' => null, 'cost_price' => (int) round($price * 0.5),
            'status' => 'active', 'is_featured' => false, 'published_at' => now()->subDays(fake()->numberBetween(1, 60)),
            'meta_title' => $name.' | VELNORA DAILY', 'meta_description' => $name.' chính hãng tại VELNORA DAILY.',
        ];
    }
    public function draft(): static { return $this->state(fn () => ['status' => 'draft', 'published_at' => null]); }
    public function featured(): static { return $this->state(fn () => ['is_featured' => true]); }
    public function onSale(): static
    {
        return $this->state(fn (array $a) => ['compare_at_price' => (int) round(((int) $a['price']) * 1.25 / 10000) * 10000]);
    }
}
