<?php
namespace Tests\Unit;

use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuizScoringTest extends TestCase
{
    use RefreshDatabase;
    public function test_single_choice_scoring()
    {
        $lesson  = Lesson::factory()->create();
        $quiz    = Quiz::factory()->create(['lesson_id' => $lesson->id]);
        $student = User::factory()->create(['role' => 'student']);
        $attempt = QuizAttempt::factory()->create(['quiz_id' => $quiz->id, 'student_id' => $student->id]);

        $question      = QuizQuestion::factory()->create(['quiz_id' => $quiz->id, 'type' => 'single_choice']);
        $correctOption = QuizOption::factory()->create(['quiz_question_id' => $question->id, 'is_correct' => true]);
        $wrongOption   = QuizOption::factory()->create(['quiz_question_id' => $question->id, 'is_correct' => false]);

        // Correct answer
        QuizAnswer::factory()->create([
            'attempt_id'  => $attempt->id,
            'question_id' => $question->id,
            'option_id'   => $correctOption->id,
        ]);

        $score = $this->calculateScore($attempt);

        $this->assertEquals(100, $score);
    }

    public function test_multi_choice_scoring()
    {
        $lesson  = Lesson::factory()->create();
        $quiz    = Quiz::factory()->create(['lesson_id' => $lesson->id]);
        $student = User::factory()->create(['role' => 'student']);
        $attempt = QuizAttempt::factory()->create(['quiz_id' => $quiz->id, 'student_id' => $student->id]);

        $question = QuizQuestion::factory()->create(['quiz_id' => $quiz->id, 'type' => 'multi_choice']);
        $correct1 = QuizOption::factory()->create(['quiz_question_id' => $question->id, 'is_correct' => true]);
        $correct2 = QuizOption::factory()->create(['quiz_question_id' => $question->id, 'is_correct' => true]);
        $wrong    = QuizOption::factory()->create(['quiz_question_id' => $question->id, 'is_correct' => false]);

        // Select both correct
        QuizAnswer::factory()->create([
            'attempt_id'          => $attempt->id,
            'question_id'         => $question->id,
            'selected_option_ids' => [$correct1->id, $correct2->id],
        ]);

        $score = $this->calculateScore($attempt);

        $this->assertEquals(100, $score);
    }

    public function test_partial_multi_choice_scoring()
    {
        $lesson  = Lesson::factory()->create();
        $quiz    = Quiz::factory()->create(['lesson_id' => $lesson->id]);
        $student = User::factory()->create(['role' => 'student']);
        $attempt = QuizAttempt::factory()->create(['quiz_id' => $quiz->id, 'student_id' => $student->id]);

        $question = QuizQuestion::factory()->create(['quiz_id' => $quiz->id, 'type' => 'multi_choice']);
        $correct1 = QuizOption::factory()->create(['quiz_question_id' => $question->id, 'is_correct' => true]);
        $correct2 = QuizOption::factory()->create(['quiz_question_id' => $question->id, 'is_correct' => true]);

        // Select only one correct
        QuizAnswer::factory()->create([
            'attempt_id'          => $attempt->id,
            'question_id'         => $question->id,
            'selected_option_ids' => [$correct1->id],
        ]);

        $score = $this->calculateScore($attempt);

        $this->assertEquals(0, $score); // Must select all correct
    }

    public function test_mixed_questions_scoring()
    {
        $lesson  = Lesson::factory()->create();
        $quiz    = Quiz::factory()->create(['lesson_id' => $lesson->id]);
        $student = User::factory()->create(['role' => 'student']);
        $attempt = QuizAttempt::factory()->create(['quiz_id' => $quiz->id, 'student_id' => $student->id]);

        // Question 1: single choice, correct
        $q1   = QuizQuestion::factory()->create(['quiz_id' => $quiz->id, 'type' => 'single_choice']);
        $opt1 = QuizOption::factory()->create(['quiz_question_id' => $q1->id, 'is_correct' => true]);
        QuizAnswer::factory()->create(['attempt_id' => $attempt->id, 'question_id' => $q1->id, 'option_id' => $opt1->id]);

        // Question 2: multi choice, correct
        $q2    = QuizQuestion::factory()->create(['quiz_id' => $quiz->id, 'type' => 'multi_choice']);
        $opt2a = QuizOption::factory()->create(['quiz_question_id' => $q2->id, 'is_correct' => true]);
        $opt2b = QuizOption::factory()->create(['quiz_question_id' => $q2->id, 'is_correct' => true]);
        QuizAnswer::factory()->create(['attempt_id' => $attempt->id, 'question_id' => $q2->id, 'selected_option_ids' => [$opt2a->id, $opt2b->id]]);

        // Question 3: wrong
        $q3   = QuizQuestion::factory()->create(['quiz_id' => $quiz->id, 'type' => 'single_choice']);
        $opt3 = QuizOption::factory()->create(['quiz_question_id' => $q3->id, 'is_correct' => false]);
        QuizAnswer::factory()->create(['attempt_id' => $attempt->id, 'question_id' => $q3->id, 'option_id' => $opt3->id]);

        $score = $this->calculateScore($attempt);

        $this->assertEquals(66.67, round($score, 2)); // 2/3 correct
    }

    private function calculateScore(QuizAttempt $attempt): float
    {
        $quiz    = $attempt->quiz;
        $answers = $attempt->answers()->with(['question.options'])->get();

        if ($answers->isEmpty()) {
            return 0;
        }

        $correctCount   = 0;
        $totalQuestions = $quiz->questions()->count();

        foreach ($answers as $answer) {
            $question       = $answer->question;
            $correctOptions = $question->options()->where('is_correct', true)->pluck('id')->toArray();

            if ($question->type === 'single_choice') {
                if ($answer->option_id && in_array($answer->option_id, $correctOptions)) {
                    $correctCount++;
                }
            } elseif ($question->type === 'multi_choice') {
                $selectedIds = $answer->selected_option_ids ?? [];
                if (! empty($selectedIds) && array_diff($selectedIds, $correctOptions) === [] && count($selectedIds) === count($correctOptions)) {
                    $correctCount++;
                }
            }
        }

        return ($correctCount / $totalQuestions) * 100;
    }
}
