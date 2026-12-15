<?php
namespace Database\Factories;
use App\Models\Size;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** @extends Factory<Size> */
class SizeFactory extends Factory
{
    public function definition(): array
    {
        $code = fake()->randomElement(['XS', 'S', 'M', 'L', 'XL']).'-'.Str::upper(Str::random(5));
        return ['name' => $code, 'code' => $code, 'sort_order' => fake()->numberBetween(1, 20), 'is_active' => true];
    }
    public function inactive(): static { return $this->state(fn () => ['is_active' => false]); }
}
