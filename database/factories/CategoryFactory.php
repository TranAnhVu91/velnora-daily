<?php
namespace Database\Factories;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** @extends Factory<Category> */
class CategoryFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->randomElement(['Áo nữ', 'Đầm', 'Váy', 'Chân váy', 'Quần nữ', 'Áo khoác', 'Phụ kiện']).' '.Str::upper(Str::random(4));
        return [
            'parent_id' => null, 'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'description' => 'Danh mục thời trang nữ tối giản, thanh lịch.',
            'image_path' => '/assets/col-essentials.jpg',
            'status' => 'active', 'sort_order' => fake()->numberBetween(1, 20),
            'meta_title' => $name.' | VELNORA DAILY', 'meta_description' => 'Khám phá '.$name.' tại VELNORA DAILY.',
        ];
    }
    public function child(): static { return $this->state(fn () => ['parent_id' => Category::factory()]); }
    public function inactive(): static { return $this->state(fn () => ['status' => 'inactive']); }
}
