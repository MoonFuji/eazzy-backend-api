<?php
namespace Tests\Feature\Downloads;

use App\Models\DeviceSession;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonAsset;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class LessonDownloadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('media.asset_disk', 'lesson_assets');
        Storage::fake('lesson_assets');
    }

    public function test_entitled_student_receives_download_bundle(): void
    {
        [$student, $lesson, $asset] = $this->prepareLessonWithEnrollment();
        [$headers]                  = $this->authenticate($student);

        $payload = $this->withHeaders($headers)
            ->getJson(route('catalog.lessons.show', ['lesson' => $lesson->id]))
            ->assertOk()
            ->json('data.download');

        $this->assertNotEmpty($payload['license_token']);
        $this->assertSame($asset->segment_prefix, $payload['segment_prefix']);
        $this->assertStringContainsString("/api/lessons/{$lesson->id}/manifest", $payload['manifest_url']);

        $this->assertDatabaseHas('student_downloads', [
            'user_id'   => $student->id,
            'lesson_id' => $lesson->id,
        ]);
    }

    public function test_student_can_exchange_license_token_for_encryption_key(): void
    {
        [$student, $lesson, $asset] = $this->prepareLessonWithEnrollment();
        [$headers]                  = $this->authenticate($student);

        $bundle = $this->withHeaders($headers)
            ->getJson(route('catalog.lessons.show', ['lesson' => $lesson->id]))
            ->assertOk()
            ->json('data.download');

        $response = $this->withHeaders($headers)
            ->postJson(route('lessons.license', ['lesson' => $lesson->id]), [
                'license_token' => $bundle['license_token'],
            ])
            ->assertOk()
            ->json('data');

        $this->assertSame($asset->segment_prefix, $response['segment_prefix']);
        $this->assertSame($asset->iv, $response['iv']);
        $this->assertArrayHasKey('key', $response);
        $this->assertArrayHasKey('watermark', $response);

        $this->assertDatabaseHas('student_downloads', [
            'user_id'          => $student->id,
            'lesson_id'        => $lesson->id,
            'license_key_hash' => hash('sha256', $response['key']),
        ]);
    }

    public function test_student_can_mark_download_complete(): void
    {
        [$student, $lesson] = $this->prepareLessonWithEnrollment();
        [$headers]          = $this->authenticate($student);

        $bundle = $this->withHeaders($headers)
            ->getJson(route('catalog.lessons.show', ['lesson' => $lesson->id]))
            ->assertOk()
            ->json('data.download');

        $this->withHeaders($headers)
            ->postJson(route('lessons.license', ['lesson' => $lesson->id]), [
                'license_token' => $bundle['license_token'],
            ])
            ->assertOk();

        $download = $this->withHeaders($headers)
            ->postJson(route('lessons.downloads.complete', ['lesson' => $lesson->id]), [
                'bytes_downloaded' => 1024,
                'bytes_total'      => 2048,
                'checksum'         => 'abc123',
                'network_state'    => 'wifi',
                'notes'            => 'downloaded in background',
            ])
            ->assertOk()
            ->json('download');

        $this->assertSame(1024, $download['bytes_downloaded']);
        $this->assertSame('abc123', $download['checksum']);

        $this->assertDatabaseHas('student_downloads', [
            'user_id'          => $student->id,
            'lesson_id'        => $lesson->id,
            'bytes_downloaded' => 1024,
            'network_state'    => 'wifi',
        ]);
    }

    private function prepareLessonWithEnrollment(): array
    {
        $student = User::factory()->create();
        $module  = Module::factory()->create(['is_published' => true]);
        $lesson  = Lesson::factory()->create([
            'module_id'    => $module->id,
            'is_published' => true,
        ]);

        $asset = LessonAsset::factory()->create([
            'lesson_id'     => $lesson->id,
            'manifest_path' => "lessons/{$lesson->id}/master.m3u8",
            'segment_prefix' => "lessons/{$lesson->id}/segment",
        ]);

        Storage::disk('lesson_assets')->put($asset->manifest_path, '#EXTM3U');

        Enrollment::factory()->create([
            'user_id'   => $student->id,
            'module_id' => $module->id,
            'status'    => 'active',
        ]);

        return [$student, $lesson, $asset];
    }

    private function authenticate(User $user, ?string $deviceId = null): array
    {
        $deviceId ??= 'device-' . Str::random(8);

        $tokenResult = $user->createToken("device:{$deviceId}");
        $accessToken = $tokenResult->accessToken;

        $session = DeviceSession::factory()->create([
            'user_id'     => $user->id,
            'device_id'   => $deviceId,
            'token_id'    => $accessToken?->id,
            'device_info' => [
                'is_rooted'     => false,
                'is_jailbroken' => false,
                'is_emulator'   => false,
            ],
        ]);

        return [[
            'Authorization' => 'Bearer ' . $tokenResult->plainTextToken,
        ], $session];
    }
}
