<?php
namespace Tests\Feature\Downloads;

use App\Models\DeviceSession;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonAsset;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class LessonSegmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_entitled_student_can_stream_segment(): void
    {
        Storage::fake('lesson_assets');

        [$student, $lesson, $asset] = $this->setupLesson();
        Storage::disk('lesson_assets')->put("lessons/{$lesson->id}/segments/segment_000.ts", 'dummy');

        $headers = $this->authenticate($student);

        $this->withHeaders($headers)
            ->get(route('lessons.segments.show', ['lesson' => $lesson->id, 'segment' => 'segment_000.ts']))
            ->assertOk();
    }

    private function setupLesson(): array
    {
        $student = User::factory()->create();
        $module  = Module::factory()->create(['is_published' => true]);
        $lesson  = Lesson::factory()->create(['module_id' => $module->id, 'is_published' => true]);
        $asset   = LessonAsset::factory()->create([
            'lesson_id'     => $lesson->id,
            'manifest_path' => "lessons/{$lesson->id}/master.m3u8",
            'segment_prefix' => "lessons/{$lesson->id}/segments/segment",
            'transcode_status' => 'ready',
        ]);

        Enrollment::factory()->create(['user_id' => $student->id, 'module_id' => $module->id]);

        return [$student, $lesson, $asset];
    }

    private function authenticate(User $user): array
    {
        $deviceId    = 'device-' . Str::random(6);
        $tokenResult = $user->createToken("device:{$deviceId}");
        $accessToken = $tokenResult->accessToken;

        DeviceSession::factory()->create([
            'user_id'     => $user->id,
            'device_id'   => $deviceId,
            'token_id'    => $accessToken?->id,
            'device_info' => [
                'is_rooted' => false,
            ],
        ]);

        return ['Authorization' => 'Bearer ' . $tokenResult->plainTextToken];
    }
}
