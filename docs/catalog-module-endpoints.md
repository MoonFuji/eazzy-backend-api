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
    "level": "beginner",
    "tags": ["finance", "budget"],
    "estimated_duration_minutes": 90,
    "thumbnail_url": "https://cdn.example.com/thumbnails/budgeting.png",
    "order_index": 1,
    "is_published": true
  }
  ```
- Notes:
  - `slug` optional; generated from title when missing.
  - `published_at` defaults to `now()` when `is_published` true. Send `null` to unpublish.
  - Tags are normalised to lowercase unique strings.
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
- Response: paginated modules including lessons (published only) when eager loaded by default.

### Module Detail
- **GET** `/api/catalog/modules/{module}`
- Returns `404` if module is unpublished.
- Body includes ordered published lessons and each lesson's resources.

### Lesson Detail
- **GET** `/api/catalog/lessons/{lesson}`
- Returns `404` if lesson is unpublished or parent module is unpublished.
- Response includes the lesson, ordered resources, and a light parent module stub (`id`, `title`, `slug`).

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
