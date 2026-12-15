<?php
namespace Database\Factories;
use App\Models\Permission;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** @extends Factory<Permission> */
class PermissionFactory extends Factory
{
    public function definition(): array
    {
        $name = 'module-'.Str::lower(Str::random(8)).'.view';
        return ['name' => $name, 'guard_name' => 'web', 'description' => 'Quyền mẫu '.$name];
    }
}
