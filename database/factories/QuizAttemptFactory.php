<?php
namespace Database\Factories;

use App\Models\QuizAttempt;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\QuizAttempt>
 */
class QuizAttemptFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = QuizAttempt::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'status'       => fake()->randomElement(['in_progress', 'submitted', 'graded']),
            'score'        => fake()->optional(0.8)->randomFloat(2, 0, 100), // 80% chance of having score
            'started_at'   => fake()->dateTimeBetween('-1 week'),
            'submitted_at' => fake()->optional()->dateTimeBetween('-1 week'),
        ];
    }

    /**
     * Indicate that the attempt is in progress.
     */
    public function inProgress(): static
    {
        return $this->state(fn(array $attributes) => [
            'status'       => 'in_progress',
            'score'        => null,
            'submitted_at' => null,
        ]);
    }

    /**
     * Indicate that the attempt is submitted.
     */
    public function submitted(): static
    {
        return $this->state(fn(array $attributes) => [
            'status'       => 'submitted',
            'submitted_at' => fake()->dateTimeBetween('-1 week'),
        ]);
    }

    /**
     * Indicate that the attempt is graded.
     */
    public function graded(): static
    {
        return $this->state(fn(array $attributes) => [
            'status'       => 'graded',
            'score'        => fake()->randomFloat(2, 0, 100),
            'submitted_at' => fake()->dateTimeBetween('-1 week'),
        ]);
    }
}
