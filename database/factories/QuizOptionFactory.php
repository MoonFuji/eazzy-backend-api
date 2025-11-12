<?php
namespace Database\Factories;

use App\Models\QuizOption;
use App\Models\QuizQuestion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\QuizOption>
 */
class QuizOptionFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = QuizOption::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'quiz_question_id' => QuizQuestion::factory(),
            'text'             => fake()->sentence(),
            'is_correct'       => fake()->boolean(25), // 25% chance of being correct
            'order_index'      => fake()->numberBetween(0, 10),
        ];
    }

    /**
     * Indicate that the option is correct.
     */
    public function correct(): static
    {
        return $this->state(fn(array $attributes) => [
            'is_correct' => true,
        ]);
    }

    /**
     * Indicate that the option is incorrect.
     */
    public function incorrect(): static
    {
        return $this->state(fn(array $attributes) => [
            'is_correct' => false,
        ]);
    }
}
