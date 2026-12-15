<?php
namespace Database\Factories;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password;
    public function definition(): array
    {
        return [
            'name' => fake('vi_VN')->name(),
            'email' => 'user-'.Str::lower(Str::random(10)).'@example.com',
            'phone' => fake()->unique()->numerify('09########'),
            'email_verified_at' => now(),
            'phone_verified_at' => null,
            'password' => static::$password ??= Hash::make('password'),
            'status' => 'active',
            'remember_token' => Str::random(10),
        ];
    }
    public function unverified(): static { return $this->state(fn () => ['email_verified_at' => null]); }
    public function inactive(): static { return $this->state(fn () => ['status' => 'inactive']); }
    /** Gán role Super Admin (tạo role nếu chưa có) sau khi tạo user. */
    public function admin(): static
    {
        return $this->afterCreating(function (User $user) {
            $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web'], ['description' => 'Super Admin']);
            $user->roles()->syncWithoutDetaching([$role->id]);
        });
    }
    public function customer(): static
    {
        return $this->afterCreating(function (User $user) {
            $role = Role::firstOrCreate(['name' => 'Customer', 'guard_name' => 'web'], ['description' => 'Customer']);
            $user->roles()->syncWithoutDetaching([$role->id]);
        });
    }
}
