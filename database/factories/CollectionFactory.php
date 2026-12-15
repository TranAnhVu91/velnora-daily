<?php
namespace Database\Factories;
use App\Models\Collection;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** @extends Factory<Collection> */
class CollectionFactory extends Factory
{
    public function definition(): array
    {
        $name = 'Bộ sưu tập '.Str::upper(Str::random(6));
        return [
            'name' => $name, 'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'description' => 'Bộ sưu tập thời trang nữ tối giản, thanh lịch.',
            'image_path' => '/assets/col-timeless.jpg', 'status' => 'active',
            'sort_order' => fake()->numberBetween(1, 20),
            'starts_at' => now()->subDays(7), 'ends_at' => null,
            'meta_title' => $name.' | VELNORA DAILY', 'meta_description' => 'Khám phá '.$name.'.',
        ];
    }
    public function draft(): static { return $this->state(fn () => ['status' => 'draft']); }
}
