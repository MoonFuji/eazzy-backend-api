<?php
namespace Database\Factories;

use App\Models\QuizQuestion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\QuizQuestion>
 */
class QuizQuestionFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = QuizQuestion::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'quiz_id'     => null, // Will be set by parent Quiz factory
            'prompt'      => fake()->sentence() . '?',
            'type'        => fake()->randomElement(['single_choice', 'multi_choice']),
            'order_index' => fake()->numberBetween(0, 10),
        ];
    }

    /**
     * Indicate that the question is single choice.
     */
    public function singleChoice(): static
    {
        return $this->state(fn(array $attributes) => [
            'type' => 'single_choice',
        ]);
    }

    /**
     * Indicate that the question is multi choice.
     */
    public function multiChoice(): static
    {
        return $this->state(fn(array $attributes) => [
            'type' => 'multi_choice',
        ]);
    }
}
