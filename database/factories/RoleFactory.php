<?php
namespace Database\Factories;
use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** @extends Factory<Role> */
class RoleFactory extends Factory
{
    public function definition(): array
    {
        $name = 'Role '.Str::upper(Str::random(8));
        return ['name' => $name, 'guard_name' => 'web', 'description' => 'Vai trò mẫu '.$name];
    }
}
