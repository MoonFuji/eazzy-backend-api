<?php
namespace Tests\Feature\Admin;

use App\Jobs\TranscodeLesson;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LessonVideoUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_upload_lesson_video_and_queue_transcode(): void
    {
        Bus::fake();
        Storage::fake('lesson_assets');

        $admin  = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $module = Module::factory()->create();
        $lesson = Lesson::factory()->create(['module_id' => $module->id]);
        $file   = UploadedFile::fake()->create('intro.mp4', 120000, 'video/mp4');

        $this->actingAs($admin, 'sanctum')
            ->postJson(route('admin.lessons.video.store', ['lesson' => $lesson->id]), [
                'video' => $file,
            ])
            ->assertAccepted();

        Storage::disk('lesson_assets')->assertExists("lessons/{$lesson->id}/source/intro.mp4");

        Bus::assertDispatched(TranscodeLesson::class, fn($job) => $job->lessonId === $lesson->id);
    }
}
