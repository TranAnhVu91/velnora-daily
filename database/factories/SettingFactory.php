<?php
namespace Database\Factories;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** @extends Factory<Setting> */
class SettingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'key' => 'factory.'.Str::lower(Str::random(10)),
            'value' => 'giá trị mẫu', 'group' => 'general', 'type' => 'string',
            'is_public' => false, 'description' => 'Cấu hình mẫu (không chứa bí mật)',
        ];
    }
    public function public(): static { return $this->state(fn () => ['is_public' => true]); }
}
