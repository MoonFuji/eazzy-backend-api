<?php
namespace Database\Factories;

use App\Models\Module;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Module>
 */
class ModuleFactory extends Factory
{
    protected $model = Module::class;

    public function definition(): array
    {
        $title = $this->faker->unique()->sentence(3);

        return [
            'title'                      => $title,
            'slug'                       => Str::slug($title . '-' . $this->faker->unique()->word()),
            'subtitle'                   => $this->faker->optional()->sentence(),
            'description'                => $this->faker->optional()->paragraph(3),
            'level'                      => $this->faker->randomElement(['beginner', 'intermediate', 'advanced']),
            'semester'                   => $this->faker->randomElement(['first', 'second']),
            'tags'                       => $this->faker->randomElements([
                'finance',
                'budgeting',
                'credit',
                'savings',
                'investing',
            ], $this->faker->numberBetween(1, 3)),
            'estimated_duration_minutes' => $this->faker->optional()->numberBetween(20, 240),
            'thumbnail_url'              => $this->faker->optional()->imageUrl(640, 480, 'education'),
            'order_index'                => $this->faker->numberBetween(0, 100),
            'is_published'               => $this->faker->boolean(70),
            'published_at'               => $this->faker->optional()->dateTimeBetween('-6 months', 'now'),
        ];
    }
}
