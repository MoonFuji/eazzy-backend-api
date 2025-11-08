<?php
namespace Database\Factories;

use App\Models\Lesson;
use App\Models\StudentProgress;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\StudentProgress> */
class StudentProgressFactory extends Factory
{
    protected $model = StudentProgress::class;

    public function definition(): array
    {
        return [
            'user_id'         => User::factory(),
            'lesson_id'       => Lesson::factory(),
            'watched_seconds' => $this->faker->numberBetween(60, 1800),
            'status'          => StudentProgress::STATUS_IN_PROGRESS,
            'last_viewed_at'  => now(),
        ];
    }
}
