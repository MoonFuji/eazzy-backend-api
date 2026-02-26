<?php
namespace Database\Factories;

use App\Models\DeviceSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\DeviceSession>
 */
class DeviceSessionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id'      => User::factory(),
            'device_id'    => fake()->uuid(),
            'device_name'  => fake()->randomElement(['iPhone', 'Android', 'Desktop', 'Tablet']),
            'device_info'  => [
                'browser' => fake()->randomElement(['Chrome', 'Firefox', 'Safari', 'Edge']),
                'os'      => fake()->randomElement(['iOS', 'Android', 'Windows', 'macOS']),
            ],
            'status'       => DeviceSession::STATUS_ACTIVE,
            'last_seen_at' => now(),
            'token_id'     => null, // Can be set later if needed
        ];
    }

    /**
     * Indicate that the device session is revoked.
     */
    public function revoked(): static
    {
        return $this->state(fn(array $attributes) => [
            'status' => DeviceSession::STATUS_REVOKED,
        ]);
    }
}
