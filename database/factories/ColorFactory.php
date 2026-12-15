<?php
namespace Database\Factories;
use App\Models\Color;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** @extends Factory<Color> */
class ColorFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->randomElement(['Ivory', 'Beige', 'Taupe', 'Cream', 'Olive', 'Navy']).' '.Str::upper(Str::random(4));
        return [
            'name' => $name, 'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'hex_code' => fake()->hexColor(), 'sort_order' => fake()->numberBetween(1, 20), 'is_active' => true,
        ];
    }
    public function inactive(): static { return $this->state(fn () => ['is_active' => false]); }
}
