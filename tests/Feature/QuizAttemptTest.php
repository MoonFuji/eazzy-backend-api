<?php
namespace Tests\Feature;

use App\Models\DeviceSession;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuizAttemptTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->student = User::factory()->create(['role' => User::ROLE_STUDENT]);
        DeviceSession::factory()->create(['user_id' => $this->student->id]);
    }

    public function test_student_can_start_quiz_attempt()
    {
        $this->actingAs($this->student, 'sanctum');
        $module = Module::factory()->create();
        $lesson = Lesson::factory()->create(['module_id' => $module->id]);
        $quiz   = Quiz::factory()->create(['lesson_id' => $lesson->id]);

        // Enroll student
        Enrollment::factory()->create([
            'user_id'   => $this->student->id,
            'module_id' => $module->id,
            'status'    => 'active',
        ]);

        $response = $this->postJson("/api/quizzes/{$quiz->id}/attempts");

        $response->assertStatus(201)
            ->assertJsonStructure(['attempt' => ['id', 'status'], 'quiz' => ['questions']]);

        $this->assertDatabaseHas('quiz_attempts', [
            'quiz_id'    => $quiz->id,
            'student_id' => $this->student->id,
            'status'     => 'in_progress',
        ]);
    }

    public function test_student_cannot_start_attempt_if_not_enrolled()
    {
        $this->actingAs($this->student, 'sanctum');
        $lesson = Lesson::factory()->create();
        $quiz   = Quiz::factory()->create(['lesson_id' => $lesson->id]);

        $response = $this->postJson("/api/quizzes/{$quiz->id}/attempts");

        $response->assertStatus(403);
    }

    public function test_student_cannot_start_concurrent_attempts()
    {
        $this->actingAs($this->student, 'sanctum');
        $lesson = Lesson::factory()->create();
        $quiz   = Quiz::factory()->create(['lesson_id' => $lesson->id]);
        Enrollment::factory()->create([
            'user_id'   => $this->student->id,
            'module_id' => $lesson->module_id,
            'status'    => 'active',
        ]);

        // Start first attempt
        $this->postJson("/api/quizzes/{$quiz->id}/attempts");

        // Try second
        $response = $this->postJson("/api/quizzes/{$quiz->id}/attempts");

        $response->assertStatus(409);
    }

    public function test_student_can_submit_answer()
    {
        $this->actingAs($this->student, 'sanctum');
        $lesson   = Lesson::factory()->create();
        $quiz     = Quiz::factory()->create(['lesson_id' => $lesson->id]);
        $attempt  = QuizAttempt::factory()->create(['quiz_id' => $quiz->id, 'student_id' => $this->student->id, 'status' => 'in_progress']);
        $question = QuizQuestion::factory()->create(['quiz_id' => $quiz->id, 'type' => 'single_choice']);
        $option   = QuizOption::factory()->create(['quiz_question_id' => $question->id]);

        $data = [
            'question_id' => $question->id,
            'option_id'   => $option->id,
        ];

        $response = $this->postJson("/api/quizzes/{$attempt->quiz_id}/attempts/{$attempt->id}/answers", $data);

        $response->assertStatus(200);

        $this->assertDatabaseHas('quiz_answers', [
            'attempt_id'  => $attempt->id,
            'question_id' => $question->id,
            'option_id'   => $option->id,
        ]);
    }

    public function test_student_can_complete_attempt()
    {
        $this->actingAs($this->student, 'sanctum');
        $lesson  = Lesson::factory()->create();
        $quiz    = Quiz::factory()->create(['lesson_id' => $lesson->id]);
        $attempt = QuizAttempt::factory()->create(['quiz_id' => $quiz->id, 'student_id' => $this->student->id, 'status' => 'in_progress']);

        $response = $this->postJson("/api/quizzes/{$attempt->quiz_id}/attempts/{$attempt->id}/complete");

        $response->assertStatus(200)
            ->assertJsonStructure(['attempt' => ['score'], 'passed']);

        $this->assertDatabaseHas('quiz_attempts', [
            'id'     => $attempt->id,
            'status' => 'graded',
        ]);
    }

    public function test_student_can_view_attempt_history()
    {
        $this->actingAs($this->student, 'sanctum');
        $lesson = Lesson::factory()->create();
        $quiz   = Quiz::factory()->create(['lesson_id' => $lesson->id]);
        QuizAttempt::factory()->count(2)->create([
            'quiz_id'    => $quiz->id,
            'student_id' => $this->student->id,
            'status'     => 'graded',
        ]);

        $response = $this->getJson("/api/quizzes/{$quiz->id}/attempts/history");

        $response->assertStatus(200)
            ->assertJsonCount(2, 'attempts');
    }

    public function test_unauthenticated_user_cannot_access_quiz()
    {
        $lesson = Lesson::factory()->create();
        $quiz   = Quiz::factory()->create(['lesson_id' => $lesson->id]);

        $response = $this->postJson("/api/quizzes/{$quiz->id}/attempts");

        $response->assertStatus(401);
    }
}
