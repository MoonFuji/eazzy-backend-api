<?php
namespace Tests\Feature\Admin;

use App\Http\Middleware\EnsureDeviceSessionIsValid;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModuleManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            EnsureDeviceSessionIsValid::class,
        ]);
    }

    public function test_admin_can_manage_catalog_content(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $moduleResponse = $this->actingAs($admin, 'sanctum')
            ->postJson(route('admin.modules.store'), [
                'title'        => 'Building Your First Budget',
                'subtitle'     => 'Learn to plan your monthly finances.',
                'description'  => 'Step-by-step guidance on budgeting.',
                'tags'         => ['Finance', 'budget'],
                'is_published' => true,
                'level'        => 'first_year',
                'semester'     => 'first',
            ])
            ->assertCreated()
            ->json();

        $lessonResponse = $this->actingAs($admin, 'sanctum')
            ->postJson(route('admin.modules.lessons.store', ['module' => $moduleResponse['data']['id']]), [
                'title'        => 'Why Budgets Matter',
                'content_type' => 'video',
                'summary'      => 'Overview of budgeting benefits.',
                'body'         => 'Detailed lesson content.',
                'video_url'    => 'https://cdn.example.com/video.mp4',
                'metadata'     => ['reading_time_minutes' => 5],
                'is_published' => true,
            ])
            ->assertCreated()
            ->json();

        $this->actingAs($admin, 'sanctum')
            ->postJson(route('admin.lessons.resources.store', ['lesson' => $lessonResponse['data']['id']]), [
                'title'         => 'Budget Template PDF',
                'resource_type' => 'pdf',
                'storage_path'  => 'lessons/templates/budget.pdf',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('modules', [
            'title'        => 'Building Your First Budget',
            'is_published' => true,
        ]);

        $this->assertDatabaseHas('lessons', [
            'title'     => 'Why Budgets Matter',
            'module_id' => $moduleResponse['data']['id'],
        ]);

        $this->assertDatabaseHas('lesson_resources', [
            'title' => 'Budget Template PDF',
        ]);

        $moduleTree = $this->actingAs($admin, 'sanctum')
            ->getJson(route('admin.modules.show', ['module' => $moduleResponse['data']['id']]))
            ->assertOk()
            ->json('data');

        $this->assertCount(1, $moduleTree['lessons']);
        $this->assertCount(1, $moduleTree['lessons'][0]['resources']);
    }

    public function test_non_admin_cannot_access_admin_routes(): void
    {
        $student = User::factory()->create([
            'role' => User::ROLE_STUDENT,
        ]);

        $this->actingAs($student, 'sanctum')
            ->getJson(route('admin.modules.index'))
            ->assertForbidden();
    }
}
