<?php
namespace Tests\Feature\Admin;

use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuizManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($this->admin, 'sanctum');
    }

    public function test_admin_can_create_quiz()
    {
        $lesson = Lesson::factory()->create();

        $data = [
            'lesson_id'     => $lesson->id,
            'title'         => 'Test Quiz',
            'is_mandatory'  => true,
            'time_limit'    => 30,
            'passing_score' => 70,
            'is_published'  => true,
        ];

        $response = $this->postJson('/api/admin/quizzes', $data);

        $response->assertStatus(201)
            ->assertJsonStructure(['quiz' => ['id', 'title', 'is_mandatory']]);

        $this->assertDatabaseHas('quizzes', $data);
    }

    public function test_admin_can_update_quiz()
    {
        $lesson = Lesson::factory()->create();
        $quiz   = Quiz::factory()->create(['lesson_id' => $lesson->id]);

        $data = [
            'title'        => 'Updated Quiz',
            'is_published' => false,
        ];

        $response = $this->patchJson("/api/admin/quizzes/{$quiz->id}", $data);

        $response->assertStatus(200);

        $this->assertDatabaseHas('quizzes', array_merge(['id' => $quiz->id], $data));
    }

    public function test_admin_can_delete_quiz()
    {
        $lesson = Lesson::factory()->create();
        $quiz   = Quiz::factory()->create(['lesson_id' => $lesson->id]);

        $response = $this->deleteJson("/api/admin/quizzes/{$quiz->id}");

        $response->assertStatus(204);

        $this->assertSoftDeleted('quizzes', ['id' => $quiz->id]);
    }

    public function test_admin_can_create_quiz_question_with_options()
    {
        $lesson = Lesson::factory()->create();
        $quiz   = Quiz::factory()->create(['lesson_id' => $lesson->id]);

        $data = [
            'prompt'      => 'What is 2+2?',
            'type'        => 'single_choice',
            'order_index' => 1,
            'options'     => [
                ['text' => '3', 'is_correct' => false, 'order_index' => 1],
                ['text' => '4', 'is_correct' => true, 'order_index' => 2],
                ['text' => '5', 'is_correct' => false, 'order_index' => 3],
            ],
        ];

        $response = $this->postJson("/api/admin/quizzes/{$quiz->id}/questions", $data);

        $response->assertStatus(201);

        $this->assertDatabaseHas('quiz_questions', [
            'quiz_id' => $quiz->id,
            'prompt'  => 'What is 2+2?',
            'type'    => 'single_choice',
        ]);

        $this->assertDatabaseCount('quiz_options', 3);
    }

    public function test_admin_can_update_quiz_question()
    {
        $lesson   = Lesson::factory()->create();
        $quiz     = Quiz::factory()->create(['lesson_id' => $lesson->id]);
        $question = QuizQuestion::factory()->create(['quiz_id' => $quiz->id]);

        $data = [
            'prompt'      => 'Updated question?',
            'order_index' => 2,
        ];

        $response = $this->patchJson("/api/admin/questions/{$question->id}", $data);

        $response->assertStatus(200);

        $this->assertDatabaseHas('quiz_questions', array_merge(['id' => $question->id], $data));
    }

    public function test_admin_can_delete_quiz_question()
    {
        $lesson   = Lesson::factory()->create();
        $quiz     = Quiz::factory()->create(['lesson_id' => $lesson->id]);
        $question = QuizQuestion::factory()->create(['quiz_id' => $quiz->id]);

        $response = $this->deleteJson("/api/admin/questions/{$question->id}");

        $response->assertStatus(204);

        $this->assertSoftDeleted('quiz_questions', ['id' => $question->id]);
    }

    public function test_validation_fails_for_invalid_quiz_data()
    {
        $data = [
            'lesson_id'     => 999, // non-existent
            'title'         => '',
            'passing_score' => 150, // over 100
        ];

        $response = $this->postJson('/api/admin/quizzes', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['lesson_id', 'title', 'passing_score']);
    }
}
