# Quiz API Endpoints

_Reference for quiz management (admin) and quiz taking (students)._

## Frontend Integration Guide: Quiz Taking Flow

### User Experience Flow
Here's how the quiz experience works from the student's perspective:

1. **Student opens a lesson page** → Lesson displays content with a "Take Quiz" button
2. **Student clicks "Take Quiz"** → Quiz questions appear one by one
3. **For each question** → Student selects an answer and clicks "Submit" or "Check Answer"
4. **After submitting answer** → Frontend shows if the answer is correct/incorrect
5. **Student proceeds to next question** → Shows "Next Question" button
6. **At the last question** → After submitting, shows "Finish Quiz" button instead of "Next"
7. **After clicking "Finish"** → Shows final score and pass/fail result
8. **Student sees attempt history** → Option to retake the quiz or go back to lesson

### API Endpoint Flow

#### Step 1: Load Lesson & Get Quiz Info
```
GET /api/catalog/lessons/{lesson_id}
GET /api/catalog/lessons/{lesson_id}/quiz
```
**Purpose**: Display lesson content and retrieve quiz metadata (title, time limit, passing score, questions).

**Response includes**: All questions with their options pre-loaded. Frontend doesn't display correct/incorrect flags to student yet.

#### Step 2: Start Quiz Attempt
```
POST /api/quizzes/{quiz_id}/attempts
```
**Purpose**: Create a quiz attempt record and start the timer (if `time_limit` exists).

**Request**: Empty body (no parameters needed)

**Response**: 
- `attempt.id` → Store this to send with each answer
- `attempt.started_at` → Use for timer countdown on frontend
- Quiz details with all questions

**Frontend Logic**: 
- Start a timer based on `time_limit` (if set)
- Display first question
- Show progress (e.g., "Question 1 of 5")

#### Step 3: Submit Each Answer (Repeat for every question)
```
POST /api/quizzes/{quiz_id}/attempts/{attempt_id}/answers
```
**Purpose**: Save student's answer for a specific question.

**Request for single-choice question**:
```json
{
  "question_id": 1,
  "option_id": 2
}
```

**Request for multi-choice question**:
```json
{
  "question_id": 2,
  "selected_option_ids": [5, 6]
}
```

**Response**: `{"message": "Answer recorded"}`

**Frontend Logic**:
- When student clicks "Submit" or "Check Answer"
- Send the selected option(s) to this endpoint
- Show visual feedback (green checkmark for correct, red X for wrong)
- Display the correct answer if student was wrong
- Enable "Next Question" button

**Important**: Backend does NOT return if answer is correct/wrong at this step. You need to:
- Compare submitted `option_id(s)` with the `is_correct` flags from the quiz questions retrieved in Step 1
- Show feedback on frontend immediately

#### Step 4: Complete Quiz Attempt
```
POST /api/quizzes/{quiz_id}/attempts/{attempt_id}/complete
```
**Purpose**: Submit the entire quiz, calculate final score, and determine pass/fail.

**Request**: Empty body (no parameters)

**Response**: 
```json
{
  "attempt": {
    "id": 1,
    "quiz_id": 1,
    "student_id": 42,
    "status": "graded",
    "started_at": "2025-11-12T10:00:00Z",
    "submitted_at": "2025-11-12T10:25:00Z",
    "score": 75.0
  },
  "score": 75.0,
  "passed": true
}
```

**Frontend Logic**:
- Call this endpoint when student clicks "Finish Quiz"
- Stop the timer
- Display final results screen with:
  - Score percentage (75.0)
  - Pass/Fail status (`passed: true/false`)
  - Comparison to passing threshold (`passing_score` from Step 1)
  - Summary: "You got X out of Y questions correct"

#### Step 5 (Optional): View Previous Attempts
```
GET /api/quizzes/{quiz_id}/attempts/history
```
**Purpose**: Show student their attempt history (all previous scores).

**Response**:
```json
{
  "attempts": [
    {
      "id": 2,
      "quiz_id": 1,
      "student_id": 42,
      "status": "graded",
      "started_at": "2025-11-12T10:30:00Z",
      "submitted_at": "2025-11-12T10:40:00Z",
      "score": 85.0
    },
    {
      "id": 1,
      "quiz_id": 1,
      "student_id": 42,
      "status": "graded",
      "started_at": "2025-11-12T10:00:00Z",
      "submitted_at": "2025-11-12T10:25:00Z",
      "score": 75.0
    }
  ]
}
```

**Frontend Logic**: Display attempt list sorted by most recent. Allow retake by clicking "Take Quiz Again".

### Complete Frontend Sequence Diagram

```
┌─────────────┐
│ Lesson Page │
└──────┬──────┘
       │
       ├─→ GET /api/catalog/lessons/{id}
       ├─→ GET /api/catalog/lessons/{id}/quiz
       │   (Display lesson + "Take Quiz" button)
       │
    [Student clicks "Take Quiz"]
       │
       ├─→ POST /api/quizzes/{quiz_id}/attempts
       │   (Start attempt, get all questions)
       │
    [Display Question 1]
       │
    [Student selects answer & clicks "Check"]
       │
       ├─→ POST /api/quizzes/{quiz_id}/attempts/{attempt_id}/answers
       │   (Save answer)
       │   (Frontend shows correct/incorrect based on option.is_correct)
       │
    [Display "Next Question" button]
       │
    [Student continues through all questions...]
       │
    [On last question, show "Finish Quiz" instead of "Next"]
       │
    [Student clicks "Finish Quiz"]
       │
       ├─→ POST /api/quizzes/{quiz_id}/attempts/{attempt_id}/complete
       │   (Calculate & return final score + pass/fail)
       │
    [Display Results Screen with Score & Pass/Fail]
       │
    (Optional: Show "View Previous Attempts" link)
       ├─→ GET /api/quizzes/{quiz_id}/attempts/history
```

### Key Implementation Notes for Frontend

1. **Answer Validation**: The backend stores answers but doesn't validate correctness during submission. You MUST:
   - Store the quiz questions from Step 1 (they include `is_correct` flags)
   - Check student's answer against those flags immediately on frontend
   - Show feedback instantly

2. **Scoring**: The backend calculates score automatically on completion (Step 4). Scoring rules:
   - **Single Choice**: Correct if student selected the one `is_correct: true` option
   - **Multi Choice**: Correct ONLY if student selected ALL correct options (exact match)
   - **Score Formula**: `(correct_questions / total_questions) * 100`

3. **Timer**: If quiz has `time_limit`:
   - Start a frontend countdown timer after Step 2
   - Show warning when time is low
   - Optionally auto-submit if time runs out

4. **No Retake During Attempt**: If student tries to take quiz again while having an active attempt (`status: in_progress`), they get `409 Conflict`. They must either:
   - Complete the current attempt, or
   - Start a fresh attempt (only one active per quiz per student)

5. **Response Structure**: All quiz questions returned in Steps 1 & 2 include:
   - Question prompt
   - Question type (`single_choice` or `multi_choice`)
   - Options with text and `is_correct` flag (visible to frontend, use for validation)
   - Order index (for displaying in sequence)

---

## Auth & Headers

| Audience | Auth | Notes |
| --- | --- | --- |
| Admin quiz management endpoints | `Authorization: Bearer <token>` (Sanctum) | User role must be `admin`; `device.session` middleware enforced. |
| Student quiz attempt endpoints | `Authorization: Bearer <token>` (Sanctum) | Any authenticated user with active enrollment in the module. |
| All requests | `Accept: application/json` | POST/PATCH bodies must be JSON. |

## Admin: Quiz Management

### Create Quiz
- **POST** `/api/admin/quizzes`
- Sample body
  ```json
  {
    "title": "Budgeting Fundamentals Quiz",
    "is_mandatory": false,
    "time_limit": 30,
    "passing_score": 70,
    "is_published": true,
    "lesson_id": 1
  }
  ```
- Notes:
  - `lesson_id` required; quiz belongs to a specific lesson.
  - `time_limit` in minutes; optional.
  - `passing_score` percentage (0-100); defaults to 70.
  - `is_published` controls visibility to students.
- Response `201 Created` returns the quiz with empty questions array.

### Update Quiz
- **PATCH** `/api/admin/quizzes/{quiz}`
- Accepts any subset of create fields.
- Response `200 OK` returns updated quiz.

### Show Quiz
- **GET** `/api/admin/quizzes/{quiz}`
- Response `200 OK` returns quiz with ordered questions and each question's options.

### Delete Quiz
- **DELETE** `/api/admin/quizzes/{quiz}`
- Soft delete; `204 No Content`.

### Create Question with Options
- **POST** `/api/admin/quizzes/{quiz}/questions`
- Sample body
  ```json
  {
    "prompt": "What is the recommended monthly savings percentage?",
    "type": "single_choice",
    "order_index": 0,
    "options": [
      {"text": "5-10%", "is_correct": false},
      {"text": "10-20%", "is_correct": true},
      {"text": "20-30%", "is_correct": false},
      {"text": "30-50%", "is_correct": false}
    ]
  }
  ```
- Notes:
  - `type`: `single_choice` or `multi_choice`.
  - `options` array required; each option has `text` and `is_correct` (boolean).
  - For `single_choice`, exactly one option should be `is_correct: true`.
  - For `multi_choice`, one or more can be correct.
- Response `201 Created` returns the question with options.

### Update Question
- **PATCH** `/api/admin/questions/{question}`
- Accepts `prompt`, `type`, `order_index`.
- Cannot update options via this endpoint (would require separate option management if needed).
- Response `200 OK` returns updated question.

### Delete Question
- **DELETE** `/api/admin/questions/{question}`
- Soft delete; `204 No Content`.

## Student: Get Lesson Quiz

### Fetch Quiz for a Lesson
- **GET** `/api/catalog/lessons/{lesson}/quiz`
- Prerequisites:
  - Lesson must be published.
  - Parent module must be published.
  - Quiz must be published.
- Response `200 OK`:
  ```json
  {
    "quiz": {
      "id": 1,
      "lesson_id": 5,
      "title": "Budgeting Fundamentals Quiz",
      "is_mandatory": false,
      "time_limit": 30,
      "passing_score": 70,
      "is_published": true,
      "published_at": "2025-11-08T10:00:00Z",
      "created_at": "2025-11-08T10:00:00Z",
      "updated_at": "2025-11-08T10:00:00Z",
      "questions": [
        {
          "id": 1,
          "quiz_id": 1,
          "prompt": "What is the recommended monthly savings percentage?",
          "type": "single_choice",
          "order_index": 0,
          "created_at": "2025-11-08T10:00:00Z",
          "updated_at": "2025-11-08T10:00:00Z",
          "options": [
            {"id": 1, "quiz_question_id": 1, "text": "5-10%", "is_correct": false, "created_at": "2025-11-08T10:00:00Z", "updated_at": "2025-11-08T10:00:00Z"},
            {"id": 2, "quiz_question_id": 1, "text": "10-20%", "is_correct": true, "created_at": "2025-11-08T10:00:00Z", "updated_at": "2025-11-08T10:00:00Z"}
          ]
        }
      ]
    }
  }
  ```
- Error responses:
  - `404 Not Found` if lesson/module unpublished or no published quiz exists: `{"message": "No published quiz found for this lesson"}`

## Student: Quiz Attempts

Students can only access quizzes for lessons in modules they are enrolled in (`enrollment.status = 'active'`).

### Start Quiz Attempt
- **POST** `/api/quizzes/{quiz}/attempts`
- Prerequisites:
  - User must be enrolled in the quiz's module.
  - No active attempt (`status = 'in_progress'`) for this quiz.
  - Quiz must be published.
- Response `201 Created`:
  ```json
  {
    "attempt": {
      "id": 1,
      "quiz_id": 1,
      "student_id": 42,
      "status": "in_progress",
      "started_at": "2025-11-12T10:00:00Z",
      "score": null,
      "submitted_at": null
    },
    "quiz": {
      "id": 1,
      "title": "Budgeting Fundamentals Quiz",
      "time_limit": 30,
      "passing_score": 70,
      "questions": [
        {
          "id": 1,
          "prompt": "What is the recommended monthly savings percentage?",
          "type": "single_choice",
          "order_index": 0,
          "options": [
            {"id": 1, "text": "5-10%", "is_correct": false},
            {"id": 2, "text": "10-20%", "is_correct": true},
            {"id": 3, "text": "20-30%", "is_correct": false},
            {"id": 4, "text": "30-50%", "is_correct": false}
          ]
        }
      ]
    }
  }
  ```

### Submit Answer
- **POST** `/api/quizzes/{quiz}/attempts/{attempt}/answers`
- Prerequisites:
  - Attempt belongs to authenticated user.
  - Attempt status is `in_progress`.
- Sample body for single choice:
  ```json
  {
    "question_id": 1,
    "option_id": 2
  }
  ```
- Sample body for multi choice:
  ```json
  {
    "question_id": 2,
    "selected_option_ids": [5, 6]
  }
  ```
- Notes:
  - Use `option_id` for single choice, `selected_option_ids` array for multi choice.
  - Updates or creates answer record for the attempt/question pair.
- Response `200 OK`:
  ```json
  {
    "message": "Answer recorded"
  }
  ```

### Complete Attempt
- **POST** `/api/quizzes/{quiz}/attempts/{attempt}/complete`
- Prerequisites:
  - Attempt belongs to authenticated user.
  - Attempt status is `in_progress`.
- Automatically calculates score based on submitted answers:
  - Single choice: +1 if correct option selected.
  - Multi choice: +1 if all correct options selected (exact match).
  - Score = (correct_questions / total_questions) * 100
- Updates attempt status to `graded`, sets `submitted_at` and `score`.
- Response `200 OK`:
  ```json
  {
    "attempt": {
      "id": 1,
      "quiz_id": 1,
      "student_id": 42,
      "status": "graded",
      "started_at": "2025-11-12T10:00:00Z",
      "submitted_at": "2025-11-12T10:25:00Z",
      "score": 75.0
    },
    "score": 75.0,
    "passed": true
  }
  ```

### View Attempt History
- **GET** `/api/quizzes/{quiz}/attempts/history`
- Returns all graded attempts for the quiz by the authenticated user, ordered by `submitted_at` desc.
- Response `200 OK`:
  ```json
  {
    "attempts": [
      {
        "id": 1,
        "quiz_id": 1,
        "student_id": 42,
        "status": "graded",
        "started_at": "2025-11-12T10:00:00Z",
        "submitted_at": "2025-11-12T10:25:00Z",
        "score": 75.0
      },
      {
        "id": 2,
        "quiz_id": 1,
        "student_id": 42,
        "status": "graded",
        "started_at": "2025-11-11T15:00:00Z",
        "submitted_at": "2025-11-11T15:30:00Z",
        "score": 60.0
      }
    ]
  }
  ```

## Error Responses

### Validation Errors
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "title": ["The title field is required."],
    "lesson_id": ["The selected lesson id is invalid."]
  }
}
```

### Authorization / Access Errors
- Not enrolled: `403 Forbidden` `{"message": "Not enrolled in this module"}`
- Attempt already in progress: `409 Conflict` `{"message": "Attempt already in progress"}`
- Attempt not in progress: `422 Unprocessable Entity` `{"message": "Attempt is not in progress"}`
- Unauthorized (wrong user): `403 Forbidden` `{"message": "Unauthorized"}`
- Quiz not found or unpublished: `404 Not Found`

### Authentication Errors
- No token: `401 Unauthorized`
- Invalid token: `401 Unauthorized`

## Business Rules

- **Enrollment Required**: Students must have an active enrollment in the module containing the quiz's lesson.
- **Single Active Attempt**: Only one attempt can be in progress per quiz per student.
- **Scoring**: Automatic grading on completion. Passing threshold defined per quiz.
- **Soft Deletes**: Questions and quizzes use soft deletes; answers and attempts are hard deleted on quiz deletion.
- **Publishing**: Only published quizzes are visible to students.

## Testing Notes

- Admin routes require admin token (`admin@example.com` / `password`).
- Student routes require enrolled user (`student@example.com` / `password`).
- Test coverage in:
  - `tests/Feature/Admin/QuizTest.php`
  - `tests/Feature/Admin/QuizManagementTest.php`
  - `tests/Feature/QuizAttemptTest.php`
  - `tests/Unit/QuizScoringTest.php`

## Postman Collection

Quiz endpoints are included in `docs/quiz-postman-collection.json`. Import the collection and set the following variables:
- `base_url`: `http://localhost:8002/api`
- `admin_token`: Bearer token for admin user
- `student_token`: Bearer token for enrolled student
- `quiz_id`: ID of a quiz
- `attempt_id`: ID of a quiz attempt
- `question_id`: ID of a quiz question
- `lesson_id`: ID of a lesson (for creating quizzes)

## Seeder Data

Quizzes are seeded with lessons during `php artisan db:seed`. Each lesson may have one quiz with multiple questions and options.</content>
<parameter name="filePath">/home/moon/Documents/eazzy_backend/docs/quiz-api-endpoints.md
