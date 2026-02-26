<?php
namespace Database\Factories;

use App\Models\Lesson;
use App\Models\Module;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Lesson>
 */
class LessonFactory extends Factory
{
    protected $model = Lesson::class;

    public function definition(): array
    {
        $title = $this->faker->unique()->sentence(4);

        $contentType = $this->faker->randomElement([
            Lesson::CONTENT_TYPE_TEXT,
            Lesson::CONTENT_TYPE_VIDEO,
            Lesson::CONTENT_TYPE_AUDIO,
        ]);

        return [
            'module_id'        => Module::factory(),
            'title'            => $title,
            'slug'             => Str::slug($title . '-' . $this->faker->unique()->word()),
            'content_type'     => $contentType,
            'summary'          => $this->faker->optional()->paragraph(),
            'body'             => $this->faker->optional()->paragraphs(3, true),
            'video_url'        => $contentType === Lesson::CONTENT_TYPE_VIDEO ? $this->faker->url() : null,
            'metadata'         => [
                'download_size_mb' => $this->faker->optional()->randomFloat(1, 5, 250),
            ],
            'duration_minutes' => $this->faker->optional()->numberBetween(5, 60),
            'order_index'      => $this->faker->numberBetween(0, 50),
            'is_published'     => $this->faker->boolean(60),
            'published_at'     => $this->faker->optional()->dateTimeBetween('-3 months', 'now'),
        ];
    }
}
