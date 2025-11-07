<?php
namespace Tests\Feature\Catalog;

use App\Http\Middleware\EnsureDeviceSessionIsValid;
use App\Models\Lesson;
use App\Models\LessonResource;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModuleCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            EnsureDeviceSessionIsValid::class,
        ]);
    }

    public function test_student_can_list_published_modules(): void
    {
        $student = User::factory()->create();

        Module::factory()->create([
            'title'        => 'Published Module',
            'is_published' => true,
            'tags'         => ['finance', 'budget'],
            'level'        => 'beginner',
        ]);

        Module::factory()->create([
            'title'        => 'Hidden Module',
            'is_published' => false,
        ]);

        $response = $this->actingAs($student, 'sanctum')
            ->getJson(route('catalog.modules.index', [
                'level' => 'beginner',
                'tag'   => 'finance',
            ]))
            ->assertOk()
            ->json('data');

        $this->assertCount(1, $response);
        $this->assertSame('Published Module', $response[0]['title']);
        $this->assertSame('beginner', $response[0]['level']);
        $this->assertEqualsCanonicalizing(['finance', 'budget'], $response[0]['tags']);
    }

    public function test_student_can_view_module_details_with_published_lessons_only(): void
    {
        $student = User::factory()->create();

        $module = Module::factory()->create([
            'title'        => 'Personal Finance',
            'is_published' => true,
        ]);

        $publishedLesson = Lesson::factory()->create([
            'module_id'    => $module->id,
            'title'        => 'Setting Up a Budget',
            'is_published' => true,
        ]);

        $unpublishedLesson = Lesson::factory()->create([
            'module_id'    => $module->id,
            'title'        => 'Hidden Draft Lesson',
            'is_published' => false,
        ]);

        LessonResource::factory()->create([
            'lesson_id'     => $publishedLesson->id,
            'title'         => 'Worksheet PDF',
            'resource_type' => 'pdf',
            'storage_path'  => 'lessons/worksheet.pdf',
        ]);

        LessonResource::factory()->create([
            'lesson_id'     => $unpublishedLesson->id,
            'title'         => 'Draft Resource',
            'resource_type' => 'pdf',
            'storage_path'  => 'lessons/draft.pdf',
        ]);

        $data = $this->actingAs($student, 'sanctum')
            ->getJson(route('catalog.modules.show', ['module' => $module->id]))
            ->assertOk()
            ->json('data');

        $this->assertSame('Personal Finance', $data['title']);
        $this->assertCount(1, $data['lessons']);
        $this->assertSame('Setting Up a Budget', $data['lessons'][0]['title']);
        $this->assertCount(1, $data['lessons'][0]['resources']);
        $this->assertSame('Worksheet PDF', $data['lessons'][0]['resources'][0]['title']);
    }

    public function test_unpublished_module_is_not_accessible(): void
    {
        $student = User::factory()->create();
        $module  = Module::factory()->create(['is_published' => false]);

        $this->actingAs($student, 'sanctum')
            ->getJson(route('catalog.modules.show', ['module' => $module->id]))
            ->assertNotFound();
    }

    public function test_student_can_view_published_lesson(): void
    {
        $student = User::factory()->create();

        $module = Module::factory()->create(['is_published' => true]);
        $lesson = Lesson::factory()->create([
            'module_id'    => $module->id,
            'is_published' => true,
        ]);

        LessonResource::factory()->create([
            'lesson_id'     => $lesson->id,
            'title'         => 'Audio Summary',
            'resource_type' => 'audio',
            'url'           => 'https://cdn.example.com/audio.mp3',
        ]);

        $data = $this->actingAs($student, 'sanctum')
            ->getJson(route('catalog.lessons.show', ['lesson' => $lesson->id]))
            ->assertOk()
            ->json('data');

        $this->assertSame($lesson->title, $data['title']);
        $this->assertCount(1, $data['resources']);
    }

    public function test_unpublished_lesson_returns_404(): void
    {
        $student = User::factory()->create();

        $module = Module::factory()->create(['is_published' => true]);
        $lesson = Lesson::factory()->create([
            'module_id'    => $module->id,
            'is_published' => false,
        ]);

        $this->actingAs($student, 'sanctum')
            ->getJson(route('catalog.lessons.show', ['lesson' => $lesson->id]))
            ->assertNotFound();
    }
}
