<?php
namespace Database\Factories;

use App\Models\Enrollment;
use App\Models\Module;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\Enrollment> */
class EnrollmentFactory extends Factory
{
    protected $model = Enrollment::class;

    public function definition(): array
    {
        return [
            'user_id'     => User::factory(),
            'module_id'   => Module::factory(),
            'status'      => 'active',
            'enrolled_at' => now(),
            'expires_at'  => null,
        ];
    }
}
