# Catalog & Module Management API

_Reference for module authoring (admin) and catalog browsing (students) after removing categories/chapters._

## Auth & Headers

| Audience | Auth | Notes |
| --- | --- | --- |
| Admin authoring endpoints | `Authorization: Bearer <token>` (Sanctum) | User role must be `admin`; `device.session` middleware enforced. |
| Student catalog endpoints | `Authorization: Bearer <token>` (Sanctum) | Any authenticated user. |
| All requests | `Accept: application/json` | POST/PATCH bodies must be JSON. |

## Admin: Modules

### Create Module
- **POST** `/api/admin/modules`
- Sample body
  ```json
  {
    "title": "Building Your First Budget",
    "subtitle": "Plan monthly finances",
    "description": "Step-by-step budgeting fundamentals",
    "level": "first_year",
    "semester": "first",
    "tags": ["finance", "budget"],
    "estimated_duration_minutes": 90,
    "thumbnail_url": "https://cdn.example.com/thumbnails/budgeting.png",
    "order_index": 1,
    "is_published": true,
    "offer_ids": [1, 2]
  }
  ```
- Notes:
  - `slug` optional; generated from title when missing.
  - `published_at` defaults to `now()` when `is_published` true. Send `null` to unpublish.
  - Tags are normalised to lowercase unique strings.
  - `offer_ids` lets admins explicitly attach the module to existing offers; omit to auto-link by level/semester.
- Response `201 Created` returns the module with ordered lessons (empty initially).

### List Modules
- **GET** `/api/admin/modules`
- Query params:
  - `search` → fuzzy match across title/subtitle.
  - `tag` → comma-separated tags; each must be present.
  - `level` → optional difficulty filter.
  - `is_published` (bool) and `per_page` (int) for pagination control.
- Response: Laravel paginator with module resources including nested lessons when requested via `?with=lessons` (default eager load already includes lessons with resources sorted by `order_index`).

### Retrieve / Update / Delete
- **GET** `/api/admin/modules/{module}` returns the module with ordered lessons and each lesson's resources.
- **PATCH** `/api/admin/modules/{module}` accepts any subset of create fields.
- **DELETE** `/api/admin/modules/{module}` → `204 No Content` (soft delete).

## Admin: Lessons

Lessons belong directly to a module.

### Create Lesson
- **POST** `/api/admin/modules/{module}/lessons`
- Sample body
  ```json
  {
    "title": "Why Budgets Matter",
    "content_type": "video",
    "summary": "Key benefits of budgeting",
    "body": "<p>Detailed lesson content</p>",
    "video_url": "https://cdn.example.com/videos/budgets.mp4",
    "metadata": {"reading_time_minutes": 5},
    "duration_minutes": 6,
    "order_index": 0,
    "is_published": true
  }
  ```
- `slug` optional; unique per module.
- `content_type` enum: `text`, `video`, `audio`, `download`.
- Response `201 Created` returns the lesson with its resources (empty array initially).

### Manage Lessons
- **GET** `/api/admin/modules/{module}/lessons` → ordered list with resources.
- **GET** `/api/admin/lessons/{lesson}` → single lesson with resources.
- **PATCH** `/api/admin/lessons/{lesson}` → update fields; handles publish/unpublish timestamps.
- **DELETE** `/api/admin/lessons/{lesson}` → soft delete.

### Upload Lesson Video (Admin Dashboard)
- **POST** `/api/admin/lessons/{lesson}/video`
- **Headers**: `Content-Type: multipart/form-data`
- **Body fields**:
  - `video` → required file field. Accepts MP4/QuickTime. Enforce validation (`max:204800` in KB) to keep uploads <200 MB locally; adjust as needed.
  - `notes` → optional string saved alongside the transcode log for operator context.
- **Flow**:
  1. Upload stores the raw source file at `lessons/{lesson_id}/source/{uuid}.mp4` on the `lesson_assets` disk (MinIO in Docker).
  2. `lesson_assets` row is created/updated with `source_path`, `transcode_status=pending`, and the dashboard receives a JSON payload describing status.
  3. `TranscodeLesson` job is dispatched onto the `media` queue. The queue worker container must be running (`docker compose up queue`).
  4. Once FFmpeg finishes, the manifest + encrypted segments are stored and `transcode_status` flips to `ready`, exposing download bundles to students.
- **Response 202**:
  ```json
  {
    "data": {
      "lesson_id": 42,
      "source_path": "lessons/42/source/d904....mp4",
      "transcode_status": "pending",
      "segment_count": 0
    }
  }
  ```
- **Polling**: Dashboard can hit `GET /api/admin/lessons/{lesson}`; the nested `asset` relation includes `transcode_status`, `segment_count`, `duration_seconds`, etc. Consider surfacing progress UI states: `no_source`, `pending`, `processing`, `ready`, `failed`.

## Admin: Lesson Resources

### Create Resource
- **POST** `/api/admin/lessons/{lesson}/resources`
- Sample body
  ```json
  {
    "title": "Budget Template PDF",
    "resource_type": "pdf",
    "storage_path": "lessons/templates/budget.pdf",
    "order_index": 0
  }
  ```
- Either `url` or `storage_path` must be provided.
- Response `201 Created` returns the resource.

### Manage Resources
- **GET** `/api/admin/lessons/{lesson}/resources`
- **GET** `/api/admin/resources/{lesson_resource}`
- **PATCH** `/api/admin/resources/{lesson_resource}`
- **DELETE** `/api/admin/resources/{lesson_resource}`

## Student Catalog Endpoints

### List Published Modules
- **GET** `/api/catalog/modules`
- Query params:
  - `level` → filter by difficulty.
  - `search` → fuzzy match on title, subtitle, description.
  - `tag` → comma-separated list (all must match).
  - `per_page` → pagination size (default 15).
- Optional: `include_lessons=true` returns each module with published lessons/resources; omit for lightweight cards.
- Response: paginated Laravel paginator payload (`data`, `meta`) using lightweight module summaries unless `include_lessons` is set.

### List My Modules (enrolled)
- **GET** `/api/catalog/my-modules`
- Returns modules for the authenticated student based on active enrollments (`status != revoked`).
- Query params: `per_page` for pagination. Filters mirror admin tagging when needed via future iterations.
- Response: paginated list of module summaries (no lessons inline).

### Most Recent Module
- **GET** `/api/catalog/modules/recent`
- Chooses the latest `student_progress` record (by `last_viewed_at` / `updated_at`). Falls back to most recent enrollment if the student has not started any lessons.
- Response `200` JSON payload:
  ```json
  {
    "data": {
      "module": {"id": 42, "title": "Finance Basics", "level": "beginner"},
      "last_lesson": {"id": 99, "title": "Budget Kick-off"},
      "last_viewed_at": "2025-11-08T16:28:00Z"
    }
  }
  ```
- Returns `204 No Content` when the student has no enrollments or progress history.

### Module Detail
- **GET** `/api/catalog/modules/{module}`
- Returns `404` if module is unpublished.
- Body includes ordered published lessons and each lesson's resources.

### Module Offers Catalogue
- **GET** `/api/catalog/modules/{module}/offers`
- Returns all purchasable offers that unlock the requested module. Semester bundles appear first, followed by annual plans.
- Response example
  ```json
  {
    "data": [
      {
        "id": 5,
        "name": "First Year - First Semester",
        "level": "first_year",
        "type": "semester",
        "semester": "first",
        "price_cents": 18000,
        "modules_count": 5,
        "modules_titles": [
          "Financial Foundations 101",
          "Smart Budgeting Workshop",
          "Savings Strategies for Students",
          "Credit and Borrowing Essentials",
          "Financial Tools Bootcamp"
        ]
      },
      {
        "id": 6,
        "name": "First Year - Annual",
        "level": "first_year",
        "type": "annual",
        "semester": null,
        "price_cents": 32000,
        "modules_count": 10,
        "modules_titles": [
          "Financial Foundations 101",
          "Smart Budgeting Workshop",
          "Savings Strategies for Students",
          "Credit and Borrowing Essentials",
          "Financial Tools Bootcamp",
          "Investing Basics for New Earners",
          "Risk Management and Insurance",
          "Financial Planning Studio",
          "Taxes and Compliance Basics",
          "Entrepreneurial Finance Launchpad"
        ]
      }
    ]
  }
  ```

### Mock Checkout (Dev Only)
- **POST** `/api/payments/mock-success`
- Dev-only endpoint for testing the complete checkout flow without a real payment provider.
- Request body
  ```json
  {
    "offer_id": 5,
    "provider": "mock",
    "reference": "MOCK-custom-ref",
    "meta": {"note": "test checkout"}
  }
  ```
  - `offer_id` required; must exist.
  - `provider`, `reference`, `meta` optional; reference auto-generates if omitted.
- Behaviour:
  - Creates a payment record with status `succeeded` and copies the offer's `price_cents`.
  - Enrolls authenticated user into every module in the offer (creates `enrollments` with status `active`).
  - Returns payment summary + list of unlocked module IDs.
- Response `200`:
  ```json
  {
    "message": "Payment mocked as succeeded. Access granted.",
    "payment": {
      "id": 1,
      "reference": "MOCK-20251110-ABC123",
      "status": "succeeded",
      "provider": "mock",
      "amount_cents": 18000,
      "paid_at": "2025-11-10T22:55:00+00:00"
    },
    "offer": {
      "id": 5,
      "name": "First Year - First Semester",
      "level": "first_year",
      "type": "semester"
    },
    "enrolled_module_ids": [1, 2, 3, 4, 5]
  }
  ```

## Seeder Snapshot (November 2025)

- `first_year` programme now includes ten curated modules (five per semester) with fully published lessons/resources.
- Semester offers price at `18000` DZD; annual plan price at `32000` DZD for the same level.
- Additional sample modules exist for `second_year`, `third_year`, and `adult_learning` to exercise filtering.
- Test accounts remain: `admin@example.com`, `professor@example.com`, `student@example.com` (`password`).

### Lesson Detail
- **GET** `/api/catalog/lessons/{lesson}`
- Returns `404` if lesson is unpublished or parent module is unpublished.
- Response includes the lesson, ordered resources, and a light parent module stub (`id`, `title`, `slug`).

### Get Lesson Thumbnail
- **GET** `/api/lessons/{lesson}/thumbnail`
- Retrieves the thumbnail URL for a lesson (student access only, requires enrollment).
- Returns the API endpoint for streaming/downloading the thumbnail image.
- Response `200`:
  ```json
  {
    "thumbnail_url": "/api/lessons/{lesson}/thumbnail/stream",
    "lesson_id": 5,
    "lesson_title": "Why Budgets Matter"
  }
  ```
- Response `404` if no thumbnail is available:
  ```json
  {
    "message": "No thumbnail available for this lesson."
  }
  ```
- Response `403` if user is not enrolled:
  ```json
  {
    "message": "You are not enrolled in this module."
  }
  ```

### Stream Lesson Thumbnail (Recommended for Flutter)
- **GET** `/api/lessons/{lesson}/thumbnail/stream`
- Streams the thumbnail image inline for direct display in Flutter UI.
- Most efficient for showing thumbnails in lesson lists or detail views.
- Returns `image/jpeg`, `image/png`, or `image/webp` depending on uploaded format.
- Caches for 24 hours (`Cache-Control: public, max-age=86400`).
- Response `200`: Binary image data
  ```
  Content-Type: image/jpeg
  Content-Disposition: inline
  ```

### Download Lesson Thumbnail
- **GET** `/api/lessons/{lesson}/thumbnail/download`
- Downloads the thumbnail file to the device.
- Useful for offline access or local caching in Flutter.
- Returns file as attachment:
  ```
  Content-Type: image/jpeg
  Content-Disposition: attachment; filename="lesson-slug-thumbnail.jpg"
  ```

### Lesson Quiz
- **GET** `/api/catalog/lessons/{lesson}/quiz`
- Returns the published quiz for the lesson, including all questions and options.
- Returns `404` if:
  - The lesson is unpublished or parent module is unpublished.
  - No published quiz exists for the lesson.
- Response `200`:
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
            {
              "id": 1,
              "quiz_question_id": 1,
              "text": "5-10%",
              "is_correct": false,
              "created_at": "2025-11-08T10:00:00Z",
              "updated_at": "2025-11-08T10:00:00Z"
            },
            {
              "id": 2,
              "quiz_question_id": 1,
              "text": "10-20%",
              "is_correct": true,
              "created_at": "2025-11-08T10:00:00Z",
              "updated_at": "2025-11-08T10:00:00Z"
            }
          ]
        }
      ]
    }
  }
  ```

## Error Responses
- Validation errors follow Laravel JSON format:
  ```json
  {
    "message": "The given data was invalid.",
    "errors": {
      "title": ["The title field is required."]
    }
  }
  ```
- Authorization failure (non-admin hitting admin routes): `403 Forbidden` with `{"message":"Forbidden."}`.
- Not found: `404 Not Found` with `{"message":"Not Found"}`.

## Testing Notes
- Admin routes require an admin-role token. Seeder provides `admin@example.com` / `password`.
- Student routes accept any authenticated user (`student@example.com` / `password`).
- Coverage lives in:
  - `tests/Feature/Admin/ModuleManagementTest.php`
  - `tests/Feature/Catalog/ModuleCatalogTest.php`
