<?php
namespace Database\Factories;

use App\Models\Lesson;
use App\Models\StudentDownload;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<\App\Models\StudentDownload> */
class StudentDownloadFactory extends Factory
{
    protected $model = StudentDownload::class;

    public function definition(): array
    {
        return [
            'user_id'              => User::factory(),
            'lesson_id'            => Lesson::factory(),
            'device_id'            => Str::uuid()->toString(),
            'license_token_hash'   => null,
            'license_jti'          => null,
            'license_key_hash'     => null,
            'license_expires_at'   => null,
            'last_seen_at'         => null,
            'downloaded_at'        => null,
            'checksum_verified_at' => null,
            'revoked_at'           => null,
            'revocation_reason'    => null,
            'bytes_total'          => $this->faker->numberBetween(50, 800) * 1024 * 1024,
            'bytes_downloaded'     => 0,
            'checksum'             => null,
            'network_state'        => null,
            'notes'                => null,
        ];
    }
}
