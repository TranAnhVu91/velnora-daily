<?php
namespace Database\Factories;
use App\Models\Brand;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** @extends Factory<Brand> */
class BrandFactory extends Factory
{
    public function definition(): array
    {
        $name = 'Thương hiệu '.Str::upper(Str::random(6));
        return [
            'name' => $name, 'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'description' => 'Thương hiệu thời trang nữ giả lập cho dữ liệu mẫu.',
            'logo_path' => '/assets/logo-full.png', 'status' => 'active',
            'sort_order' => fake()->numberBetween(1, 20),
        ];
    }
    public function inactive(): static { return $this->state(fn () => ['status' => 'inactive']); }
}
