<?php
namespace Database\Factories;
use App\Models\CustomerProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<CustomerProfile> */
class CustomerProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'first_name' => fake('vi_VN')->firstNameFemale(),
            'last_name' => fake('vi_VN')->lastName(),
            'date_of_birth' => fake()->dateTimeBetween('-45 years', '-20 years')->format('Y-m-d'),
            'gender' => 'female',
            'avatar_path' => null,
            'preferences' => ['locale' => 'vi', 'currency' => 'VND', 'newsletter' => true],
        ];
    }
}
