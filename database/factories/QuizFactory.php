<?php
namespace Database\Factories;

use App\Models\Quiz;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Quiz>
 */
class QuizFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Quiz::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title'         => fake()->sentence(),
            'is_mandatory'  => fake()->boolean(30),                         // 30% chance
            'time_limit'    => fake()->optional(0.5)->numberBetween(5, 60), // minutes
            'passing_score' => fake()->numberBetween(50, 80),
            'is_published'  => fake()->boolean(70),
            'published_at'  => fake()->optional()->dateTimeBetween('-1 month'),
        ];
    }

    /**
     * Indicate that the quiz is published.
     */
    public function published(): static
    {
        return $this->state(fn(array $attributes) => [
            'is_published' => true,
            'published_at' => fake()->dateTimeBetween('-1 month'),
        ]);
    }

    /**
     * Indicate that the quiz is mandatory.
     */
    public function mandatory(): static
    {
        return $this->state(fn(array $attributes) => [
            'is_mandatory' => true,
        ]);
    }
}
