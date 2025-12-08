<?php
namespace Database\Factories;

use App\Models\Lesson;
use App\Models\LessonAsset;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\LessonAsset> */
class LessonAssetFactory extends Factory
{
    protected $model = LessonAsset::class;

    public function definition(): array
    {
        $lessonId = $this->faker->randomNumber();

        return [
            'lesson_id'   => Lesson::factory(),
            'source_path' => "lessons/{$lessonId}/source/source.mp4",
            'manifest_path' => "lessons/{$lessonId}/master.m3u8",
            'segment_prefix' => "lessons/{$lessonId}/segments/segment",
            'encrypted_key' => '',
            'key_nonce' => '',
            'iv' => bin2hex(random_bytes(16)),
            'duration_seconds' => $this->faker->numberBetween(60, 3600),
            'file_size_mb' => $this->faker->numberBetween(50, 900),
            'checksum' => $this->faker->sha256(),
            'transcode_status' => 'ready',
            'segment_count' => $this->faker->numberBetween(50, 200),
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (LessonAsset $asset): void {
            if (! $asset->encrypted_key) {
                $asset->setPlainKey(random_bytes(16));
            }
        })->afterCreating(function (LessonAsset $asset): void {
            if (! $asset->encrypted_key) {
                $asset->setPlainKey(random_bytes(16));
                $asset->save();
            }
        });
    }

    public function pending(): static
    {
        return $this->state(fn() => ['transcode_status' => 'pending']);
    }
}
