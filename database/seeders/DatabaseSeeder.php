<?php
namespace Database\Seeders;

use App\Models\Lesson;
use App\Models\LessonResource;
use App\Models\Module;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'full_name'         => 'Test Admin',
                'password'          => 'password',
                'role'              => User::ROLE_ADMIN,
                'email_verified_at' => now(),
                'is_active'         => true,
            ]
        );

        $professor = User::query()->updateOrCreate(
            ['email' => 'professor@example.com'],
            [
                'full_name'         => 'Test Professor',
                'password'          => 'password',
                'role'              => User::ROLE_PROFESSOR,
                'email_verified_at' => now(),
                'is_active'         => true,
            ]
        );

        $student = User::query()->updateOrCreate(
            ['email' => 'student@example.com'],
            [
                'full_name'         => 'Test Student',
                'password'          => 'password',
                'role'              => User::ROLE_STUDENT,
                'email_verified_at' => now(),
                'is_active'         => true,
            ]
        );

        Module::factory()
            ->count(6)
            ->has(
                Lesson::factory()
                    ->count(4)
                    ->has(LessonResource::factory()->count(2), 'resources'),
                'lessons'
            )
            ->create();

        $this->command?->info('Seeded users: ' . implode(', ', [$admin->email, $professor->email, $student->email]));
    }
}
