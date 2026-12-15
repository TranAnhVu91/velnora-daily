<?php
namespace Database\Factories;
use App\Models\Banner;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** @extends Factory<Banner> */
class BannerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => 'Banner mẫu '.Str::upper(Str::random(5)),
            'subtitle' => 'Đẹp từ những điều giản đơn.',
            'image_path' => '/assets/hero-main.jpg', 'mobile_image_path' => '/assets/hero.jpg',
            'link_url' => '#/collections', 'position' => 'homepage_hero', 'status' => 'active',
            'sort_order' => fake()->numberBetween(1, 10), 'starts_at' => now()->subDay(), 'ends_at' => null,
        ];
    }
    public function inactive(): static { return $this->state(fn () => ['status' => 'inactive']); }
}
