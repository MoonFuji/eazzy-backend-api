<?php
namespace Database\Factories;

use App\Models\Lesson;
use App\Models\LessonResource;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LessonResource>
 */
class LessonResourceFactory extends Factory
{
    protected $model = LessonResource::class;

    public function definition(): array
    {
        $type = $this->faker->randomElement(['pdf', 'link', 'video', 'audio']);

        return [
            'lesson_id'     => Lesson::factory(),
            'title'         => $this->faker->sentence(3),
            'resource_type' => $type,
            'url'           => $type === 'link' ? $this->faker->url() : null,
            'storage_path'  => $type !== 'link' ? 'lessons/' . $this->faker->uuid() . '.dat' : null,
            'metadata'      => [
                'size_kb' => $this->faker->numberBetween(10, 5000),
            ],
            'order_index'   => $this->faker->numberBetween(0, 10),
        ];
    }
}
