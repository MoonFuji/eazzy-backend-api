<?php
namespace Tests\Feature\Catalog;

use App\Http\Middleware\EnsureDeviceSessionIsValid;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonResource;
use App\Models\Module;
use App\Models\Offer;
use App\Models\StudentProgress;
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

    public function test_student_can_list_enrolled_modules(): void
    {
        $student   = User::factory()->create();
        $published = Module::factory()->create(['title' => 'Finance Basics', 'is_published' => true]);
        $hidden    = Module::factory()->create(['title' => 'Draft Module', 'is_published' => false]);

        Enrollment::factory()->create([
            'user_id'     => $student->id,
            'module_id'   => $published->id,
            'enrolled_at' => now()->subDay(),
        ]);

        Enrollment::factory()->create([
            'user_id'   => $student->id,
            'module_id' => $hidden->id,
        ]);

        $data = $this->actingAs($student, 'sanctum')
            ->getJson(route('catalog.modules.mine'))
            ->assertOk()
            ->json('data');

        $this->assertCount(1, $data);
        $this->assertSame('Finance Basics', $data[0]['title']);
    }

    public function test_recent_module_prefers_latest_progress_record(): void
    {
        $student = User::factory()->create();
        $module  = Module::factory()->create(['is_published' => true]);
        $lesson1 = Lesson::factory()->create(['module_id' => $module->id, 'is_published' => true]);
        $lesson2 = Lesson::factory()->create(['module_id' => $module->id, 'is_published' => true]);

        Enrollment::factory()->create([
            'user_id'   => $student->id,
            'module_id' => $module->id,
        ]);

        StudentProgress::factory()->create([
            'user_id'        => $student->id,
            'lesson_id'      => $lesson2->id,
            'last_viewed_at' => now(),
        ]);

        $payload = $this->actingAs($student, 'sanctum')
            ->getJson(route('catalog.modules.recent'))
            ->assertOk()
            ->json('data');

        $this->assertSame($module->id, $payload['module']['id']);
        $this->assertSame($lesson2->id, $payload['last_lesson']['id']);
    }

    public function test_recent_module_falls_back_to_latest_enrollment(): void
    {
        $student = User::factory()->create();
        $module  = Module::factory()->create(['is_published' => true]);

        Enrollment::factory()->create([
            'user_id'     => $student->id,
            'module_id'   => $module->id,
            'enrolled_at' => now(),
        ]);

        $payload = $this->actingAs($student, 'sanctum')
            ->getJson(route('catalog.modules.recent'))
            ->assertOk()
            ->json('data');

        $this->assertSame($module->id, $payload['module']['id']);
        $this->assertArrayHasKey('last_lesson', $payload);
    }

    public function test_recent_module_returns_no_content_when_nothing_available(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student, 'sanctum')
            ->getJson(route('catalog.modules.recent'))
            ->assertNoContent();
    }

    public function test_student_can_fetch_purchasable_offers_for_module(): void
    {
        $student = User::factory()->create();

        $module = Module::factory()->create([
            'is_published' => true,
            'level'        => 'first_year',
            'semester'     => Offer::SEMESTER_FIRST,
        ]);

        $semesterOffer = Offer::create([
            'name'        => 'First Year - First Semester',
            'level'       => 'first_year',
            'offer_type'  => Offer::TYPE_SEMESTER,
            'semester'    => Offer::SEMESTER_FIRST,
            'price_cents' => 15000,
        ]);

        $annualOffer = Offer::create([
            'name'        => 'First Year - Annual',
            'level'       => 'first_year',
            'offer_type'  => Offer::TYPE_ANNUAL,
            'price_cents' => 28000,
        ]);

        $module->offers()->attach([$semesterOffer->id, $annualOffer->id]);

        $data = $this->actingAs($student, 'sanctum')
            ->getJson(route('catalog.modules.offers', ['module' => $module->id]))
            ->assertOk()
            ->json('data');

        $this->assertCount(2, $data);
        $this->assertEqualsCanonicalizing(
            [$semesterOffer->id, $annualOffer->id],
            array_column($data, 'id')
        );

        $semesterPayload = collect($data)->firstWhere('id', $semesterOffer->id);
        $this->assertSame('semester', $semesterPayload['type']);
        $this->assertSame('first', $semesterPayload['semester']);
    }

    public function test_offers_endpoint_requires_published_module(): void
    {
        $student = User::factory()->create();
        $module  = Module::factory()->create(['is_published' => false]);

        $this->actingAs($student, 'sanctum')
            ->getJson(route('catalog.modules.offers', ['module' => $module->id]))
            ->assertNotFound();
    }
}
