# Quiz Implementation Plan
_Last updated: 2025-11-11_

## Summary
Every lesson ships with a quiz composed of single-choice or multi-choice questions, giving students measurable checkpoints without restricting lesson access. This plan details the technical work required across schema design, HTTP APIs, business logic, and supporting documentation/testing while aligning module progress metrics with quiz completion.

## Milestones & Work Packages

### 1. Schema Layer
- Create chronological migrations for:
  - `quizzes` (ULID PK, FK → `lessons.id`, mandatory flag, time limit, passing score, publish timestamps, unique index on `lesson_id` to guarantee one quiz per lesson).
  - `quiz_questions` (ULID PK, FK → `quizzes.id`, prompt, enum type constrained to `single_choice` or `multi_choice`, order index).
  - `quiz_options` (ULID PK, FK → `quiz_questions.id`, text, correctness flag, order index).
  - `quiz_attempts` (ULID PK, FK → `quizzes.id`, FK → `students.user_id`, status enum, score, timestamps).
  - `quiz_answers` (composite PK via `attempt_id + question_id`, FK to related entities, `selected_option_ids` JSON for multi-choice, nullable `option_id` for single-choice submissions).
- Enforce cascading behaviour: delete quiz tree when a lesson is removed, but prefer soft deletes for admin recovery.
- Add supporting indexes (lesson_id, quiz_id, attempt status) to keep catalog queries performant.
- Update factories/seeders so catalog lessons ship with representative quizzes (single and multi-choice variants) for local testing.

### 2. Domain Models
- Introduce Eloquent models (`Quiz`, `QuizQuestion`, `QuizOption`, `QuizAttempt`, `QuizAnswer`) with guarded attributes and casts:
  - Enum casts for question type, attempt status.
  - Attribute casting for multi-select answers and metadata.
- Define relationship graph:
  - `Lesson` → `quiz` (one-to-one, required; enforced via unique index and admin tooling defaults).
  - `Quiz` → `questions` (ordered).
  - `QuizQuestion` → `options` (ordered).
  - `Quiz` → `attempts`, `QuizAttempt` → `answers` and `student`.
- Add query scopes/helpers: `published()`, `ordered()`, `activeAttemptsForStudent($studentId)`, `mandatory()`.

### 3. Validation Contracts
- Create FormRequest classes to centralise validation:
  - Admin: `StoreQuizRequest`, `UpdateQuizRequest`, `StoreQuizQuestionRequest`, `StoreQuizOptionRequest`, plus ordering/publish toggles.
  - Student: `StartQuizAttemptRequest`, `SubmitQuizAnswerRequest`, `CompleteQuizAttemptRequest`.
- Encode invariants:
  - Passing score between 0–100, time limit within reasonable bounds.
  - Questions must include at least one correct option for single or multi-choice modes.
  - Single-choice submissions must reference exactly one valid option ID.
  - Multi-choice submissions must reference distinct valid option IDs.

### 4. Admin API Surface
- Create `App\Http\Controllers\Admin\QuizController` (and subordinate controllers if splitting questions/options).
- Endpoints:
  - List quizzes for a lesson with pagination/search.
  - CRUD operations for quizzes, questions, options.
  - Publish/unpublish and re-order question/option sequences.
- Apply `EnsureUserIsAdmin` middleware and reuse JSON Resources for consistent payloads.
- Update admin routes in `routes/api.php` and register FormRequests & policies (if using Laravel policies).

### 5. Student-Facing Endpoints
- Extend existing catalog responses to expose quiz summaries (`GET /catalog/lessons/{lesson}`).
- Implement `QuizController` (student scope) with Sanctum auth + `EnsureDeviceSessionIsValid` middleware:
  - `POST /quizzes/{quiz}/attempts` → start attempt (enrollment guard, prevents concurrent attempts).
  - `POST /quizzes/{quiz}/attempts/{attempt}/answers` → submit per-question answers (supports multi-select arrays).
  - `POST /quizzes/{quiz}/attempts/{attempt}/complete` → finalise attempt, trigger scoring, set status.
  - `GET /quizzes/{quiz}/attempts/history` → retrieve previous attempts with scores/time.
- Gate access:
  - Only enrolled students with active access can interact.
  - Module progress reporting aggregates quiz results but never locks lesson playback; students can retake freely.

### 6. Business Logic & Services
- Add `App\Services\QuizEngine` (or `AttemptService`) to coordinate:
  - Attempt lifecycle (start, timeout enforcement, submission window).
  - Answer validation and scoring (single vs multi-choice, no manual grading paths required).
  - Progress aggregation feeding `StudentProgress` and module-level metrics without restricting lesson access.
- Emit domain events (`QuizAttemptStarted`, `QuizAttemptCompleted`) and push entries into `ActivityLog`.
- Provide hooks for analytics pipeline (aggregate stats per lesson/professor).

### 7. Serialization & Resources
- Create API Resources:
  - `QuizResource`, `QuizQuestionResource`, `QuizOptionResource`, `QuizAttemptResource`, `QuizAnswerResource`.
- Ensure ordered output, hide correct answers for students, and include localisation-ready fields.
- Update transformers used by admin vs student endpoints to limit exposure.

### 8. Documentation & Tooling
- Document endpoints, request/response examples, and lifecycle diagrams in:
  - `docs/api.md`
  - `docs/domain-model.md`
  - Postman collection / OpenAPI spec (`docs/openapi.yaml`)
- Capture migration decisions and ER updates; sync draw.io/mermaid diagrams with new quiz entities.

### 9. Testing Strategy
- Feature tests:
  - Admin quiz CRUD (happy path + validation failures).
  - Student attempt flow (start, answer submission, scoring, mandatory enforcement).
  - Authorization edge cases (unauthenticated, un-enrolled, expired attempts).
- Unit tests:
  - QuizEngine scoring permutations, attempt status transitions.
- Integration tests:
  - Seeder-driven lesson fetch verifying quiz embed.
- Update CI to run new suites; ensure factories produce consistent quiz trees.

### 10. Observability & Operations
- Instrument logging around attempt lifecycle and scoring outcomes.
- Add metrics (e.g., attempts per quiz, success rate) for future dashboards.
- Define retention policies (e.g., purge old attempts after N semesters) and background jobs if required.
- Ensure rate limiting on attempt endpoints to mitigate brute-force behaviour.

## Dependencies & Open Questions
- Clarify multi-attempt policy and passing criteria with product stakeholders.
- Align quiz analytics needs with professor dashboard roadmap.
- Confirm weighting and roll-up rules for module progress derived from lesson quiz completion.

## Deliverables
- Migrations + models + factories with seeding support.
- Admin/student controllers and services wired with policies/middleware.
- Comprehensive tests and updated documentation (API, domain model, Postman/OpenAPI).
- Operational instrumentation (logging, events, metrics) ready for monitoring.
