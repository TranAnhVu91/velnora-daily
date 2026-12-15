<?php
namespace Database\Factories;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** @extends Factory<Warehouse> */
class WarehouseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Kho mẫu '.Str::upper(Str::random(5)),
            'code' => 'KHO-'.strtoupper(Str::random(8)),
            'address' => 'Địa chỉ kho mẫu (chờ xác nhận)', 'province' => 'Hà Nội',
            'phone' => fake()->numerify('09########'), 'status' => 'active', 'is_default' => false,
        ];
    }
    public function default(): static { return $this->state(fn () => ['is_default' => true]); }
    public function inactive(): static { return $this->state(fn () => ['status' => 'inactive']); }
}
