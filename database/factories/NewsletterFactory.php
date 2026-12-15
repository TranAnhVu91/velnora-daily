<?php
namespace Database\Factories;
use App\Models\Newsletter;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** @extends Factory<Newsletter> */
class NewsletterFactory extends Factory
{
    public function definition(): array
    {
        return [
            'email' => 'newsletter-'.Str::lower(Str::random(10)).'@example.com',
            'status' => 'subscribed', 'source' => 'factory',
            'subscribed_at' => now(), 'unsubscribed_at' => null,
        ];
    }
    public function unsubscribed(): static
    {
        return $this->state(fn () => ['status' => 'unsubscribed', 'unsubscribed_at' => now()]);
    }
}
