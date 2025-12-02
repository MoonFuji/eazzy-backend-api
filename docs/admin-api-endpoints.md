# Admin API Endpoints Documentation

Complete API reference for the Eazzy Backend admin dashboard. All endpoints require authentication via Sanctum and admin role.

**Base URL:** `/api/admin`  
**Required Headers:**
```
Authorization: Bearer {token}
Accept: application/json
```

---

## Table of Contents

1. [Dashboard](#dashboard)
2. [Users Management](#users-management)
3. [Offers Management](#offers-management)
4. [Modules Management](#modules-management)
5. [Lessons Management](#lessons-management)
6. [Lesson Resources](#lesson-resources)
7. [Lesson Assets (Video)](#lesson-assets-video)
8. [Quizzes Management](#quizzes-management)
9. [Quiz Questions](#quiz-questions)
10. [Quiz Options](#quiz-options)
11. [Quiz Attempts](#quiz-attempts)
12. [Enrollments Management](#enrollments-management)
13. [Payments Management](#payments-management)
14. [Device Sessions](#device-sessions)
15. [Activity Logs](#activity-logs)
16. [Student Progress](#student-progress)
17. [Student Downloads](#student-downloads)

---

## Dashboard

### Get Dashboard Statistics
```
GET /admin/dashboard
```

**Response:**
```json
{
  "users": {
    "total": 150,
    "students": 140,
    "professors": 8,
    "admins": 2,
    "active": 145,
    "verified": 130,
    "new_today": 5,
    "new_week": 25
  },
  "content": {
    "modules": 12,
    "published_modules": 10,
    "lessons": 85,
    "published_lessons": 80,
    "quizzes": 45,
    "published_quizzes": 40
  },
  "enrollments": {
    "total": 500,
    "active": 480,
    "new_today": 10,
    "new_week": 45
  },
  "payments": {
    "total_count": 200,
    "paid_count": 180,
    "total_revenue": 5000000,
    "revenue_today": 50000,
    "revenue_week": 250000,
    "revenue_month": 800000
  },
  "engagement": {
    "active_sessions": 50,
    "sessions_today": 120,
    "progress_records": 2000,
    "completed_lessons": 1500,
    "quiz_attempts": 800,
    "quiz_attempts_today": 25
  },
  "downloads": {
    "total": 300,
    "active": 280,
    "revoked": 20,
    "today": 15
  },
  "assets": {
    "total": 85,
    "ready": 80,
    "pending": 2,
    "processing": 1,
    "failed": 2
  }
}
```

### Get Recent Activity
```
GET /admin/dashboard/activity
```

**Query Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `limit` | integer | Number of items per category (default: 20) |

**Response:**
```json
{
  "recent_users": [...],
  "recent_enrollments": [...],
  "recent_payments": [...],
  "recent_quiz_attempts": [...]
}
```

### Get Trends
```
GET /admin/dashboard/trends
```

**Query Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `days` | integer | Number of days to analyze (default: 30) |

**Response:**
```json
{
  "period": {
    "from": "2025-11-01",
    "to": "2025-11-30",
    "days": 30
  },
  "trends": [
    {
      "date": "2025-11-01",
      "users": 5,
      "enrollments": 12,
      "revenue": 150000,
      "quiz_attempts": 8
    }
  ]
}
```

### Get Top Content
```
GET /admin/dashboard/top-content
```

**Response:**
```json
{
  "top_modules": [...],
  "top_lessons": [...],
  "top_quizzes": [...]
}
```

---

## Users Management

### List Users
```
GET /admin/users
```

**Query Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `search` | string | Search by name, email, or phone |
| `role` | string | Filter by role: `student`, `professor`, `admin` |
| `is_active` | boolean | Filter by active status |
| `is_verified` | boolean | Filter by email verification status |
| `per_page` | integer | Items per page (default: 15) |

**Response:**
```json
{
  "data": [
    {
      "id": 1,
      "full_name": "John Doe",
      "email": "john@example.com",
      "university_name": "MIT",
      "faculty": "Computer Science",
      "study_level": "bachelor_3",
      "phone": "+1234567890",
      "language": "en",
      "role": "student",
      "is_active": true,
      "email_verified_at": "2025-11-15T10:30:00Z",
      "last_login_at": "2025-11-30T08:00:00Z",
      "created_at": "2025-11-01T12:00:00Z",
      "updated_at": "2025-11-30T08:00:00Z",
      "enrollments_count": 3,
      "device_sessions_count": 2,
      "activity_logs_count": 150
    }
  ],
  "links": {...},
  "meta": {...}
}
```

### Get User
```
GET /admin/users/{id}
```

### Create User
```
POST /admin/users
```

**Request Body:**
```json
{
  "full_name": "John Doe",
  "email": "john@example.com",
  "password": "securepassword123",
  "university_name": "MIT",
  "faculty": "Computer Science",
  "study_level": "bachelor_3",
  "phone": "+1234567890",
  "language": "en",
  "role": "student",
  "is_active": true,
  "mark_verified": false
}
```

### Update User
```
PATCH /admin/users/{id}
```

**Request Body:** (all fields optional)
```json
{
  "full_name": "John Doe Updated",
  "email": "john.new@example.com",
  "password": "newpassword123",
  "role": "professor",
  "is_active": true,
  "mark_verified": true
}
```

### Delete User
```
DELETE /admin/users/{id}
```

### Toggle User Active Status
```
POST /admin/users/{id}/toggle-active
```

### Revoke All User Sessions
```
POST /admin/users/{id}/revoke-sessions
```

### Get User's Enrollments
```
GET /admin/users/{id}/enrollments
```

### Get User's Progress
```
GET /admin/users/{id}/progress
```

**Query Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `module_id` | integer | Filter by module |
| `status` | string | Filter by status: `not_started`, `in_progress`, `completed` |

### Get User's Downloads
```
GET /admin/users/{id}/downloads
```

### Revoke All User Downloads
```
POST /admin/users/{id}/downloads/revoke
```

**Request Body:**
```json
{
  "reason": "Account suspended"
}
```

### Get User's Sessions
```
GET /admin/users/{id}/sessions
```

### Revoke All User Sessions
```
POST /admin/users/{id}/sessions/revoke
```

### Get User's Activity Logs
```
GET /admin/users/{id}/activity-logs
```

### Get User's Quiz Attempts
```
GET /admin/users/{id}/quiz-attempts
```

### Reset User's Module Progress
```
DELETE /admin/users/{user_id}/modules/{module_id}/progress
```

### Reset User's Quiz Attempts
```
DELETE /admin/users/{user_id}/quizzes/{quiz_id}/attempts
```

---

## Professors Management

Dedicated endpoints for managing professors. Professors are users with `role: professor` who can own and manage modules.

### List All Professors
```
GET /admin/professors
```

**Query Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `search` | string | Search by name, email, or phone |
| `is_active` | boolean | Filter by active status |
| `is_verified` | boolean | Filter by email verification status |
| `per_page` | integer | Items per page (default: 15) |

**Response:**
```json
{
  "data": [
    {
      "id": 5,
      "full_name": "Dr. Jane Smith",
      "email": "jane.smith@university.edu",
      "phone": "+1234567890",
      "university_name": "State University",
      "faculty": "Computer Science",
      "role": "professor",
      "is_active": true,
      "email_verified_at": "2025-01-15T10:00:00Z",
      "last_login_at": "2025-11-30T09:00:00Z",
      "modules_count": 5,
      "created_at": "2025-01-01T00:00:00Z"
    }
  ]
}
```

### Get Professors List (Simple)
Returns a simple list of active professors for dropdowns/selects.
```
GET /admin/professors/list
```

**Response:**
```json
{
  "professors": [
    {"id": 5, "full_name": "Dr. Jane Smith", "email": "jane.smith@university.edu"},
    {"id": 8, "full_name": "Prof. John Doe", "email": "john.doe@university.edu"}
  ]
}
```

### Get Professor Statistics
```
GET /admin/professors/stats
```

**Response:**
```json
{
  "total_professors": 25,
  "active_professors": 22,
  "inactive_professors": 3,
  "verified_professors": 20,
  "unverified_professors": 5,
  "professors_with_modules": 18,
  "professors_without_modules": 7,
  "professors_with_published_modules": 15,
  "total_modules": 75,
  "published_modules": 60
}
```

### Create Professor
```
POST /admin/professors
```

**Request Body:**
```json
{
  "full_name": "Dr. Jane Smith",
  "email": "jane.smith@university.edu",
  "password": "securePassword123",
  "university_name": "State University",
  "faculty": "Computer Science",
  "phone": "+1234567890",
  "language": "en",
  "is_active": true,
  "mark_verified": true
}
```

**Response (201 Created):**
```json
{
  "message": "Professor created successfully",
  "professor": {
    "id": 26,
    "full_name": "Dr. Jane Smith",
    "email": "jane.smith@university.edu",
    "role": "professor",
    "is_active": true
  }
}
```

### Get Professor Details
```
GET /admin/professors/{id}
```

**Response:**
```json
{
  "professor": {
    "id": 5,
    "full_name": "Dr. Jane Smith",
    "email": "jane.smith@university.edu",
    "university_name": "State University",
    "faculty": "Computer Science",
    "role": "professor",
    "is_active": true,
    "modules_count": 5,
    "device_sessions_count": 2,
    "activity_logs_count": 150,
    "modules": [
      {
        "id": 10,
        "title": "Introduction to Algorithms",
        "is_published": true,
        "enrollments_count": 120
      }
    ]
  },
  "statistics": {
    "total_modules": 5,
    "published_modules": 4,
    "total_students": 350,
    "total_lessons": 45,
    "total_device_sessions": 2,
    "total_activity_logs": 150
  }
}
```

### Update Professor
```
PATCH /admin/professors/{id}
```

**Request Body:**
```json
{
  "full_name": "Dr. Jane M. Smith",
  "university_name": "New University",
  "faculty": "Data Science",
  "is_active": true,
  "mark_verified": true
}
```

### Delete Professor
```
DELETE /admin/professors/{id}
```

**Note:** Cannot delete a professor who has assigned modules. Reassign or delete modules first.

**Error Response (409 Conflict):**
```json
{
  "message": "Cannot delete professor with assigned modules. Reassign or delete modules first."
}
```

### Toggle Professor Active Status
```
POST /admin/professors/{id}/toggle-active
```

**Response:**
```json
{
  "professor": {...},
  "message": "Professor deactivated"
}
```

### Get Professor's Modules
```
GET /admin/professors/{id}/modules
```

**Response:**
```json
{
  "modules": [
    {
      "id": 10,
      "title": "Introduction to Algorithms",
      "slug": "intro-algorithms",
      "is_published": true,
      "lessons_count": 12,
      "enrollments_count": 120,
      "created_at": "2025-03-01T00:00:00Z"
    }
  ]
}
```

### Assign Module to Professor
```
POST /admin/professors/{id}/modules/assign
```

**Request Body:**
```json
{
  "module_id": 15
}
```

**Response:**
```json
{
  "message": "Module assigned successfully",
  "module": {
    "id": 15,
    "title": "Advanced Algorithms",
    "professor_id": 5,
    "professor": {...}
  },
  "previous_professor": {
    "id": 8,
    "full_name": "Prof. John Doe"
  }
}
```

### Unassign Module from Professor
```
DELETE /admin/professors/{professor_id}/modules/{module_id}
```

**Response:**
```json
{
  "message": "Module unassigned successfully",
  "module": {
    "id": 15,
    "title": "Advanced Algorithms",
    "professor_id": null
  }
}
```

### Transfer Modules Between Professors
```
POST /admin/professors/{id}/modules/transfer
```

Transfer multiple modules from one professor to another.

**Request Body:**
```json
{
  "target_professor_id": 8,
  "module_ids": [10, 12, 15]
}
```

**Response:**
```json
{
  "message": "Modules transferred successfully",
  "transferred_count": 3,
  "from_professor": {
    "id": 5,
    "full_name": "Dr. Jane Smith"
  },
  "to_professor": {
    "id": 8,
    "full_name": "Prof. John Doe"
  }
}
```

---

## Offers Management

### List Offers
```
GET /admin/offers
```

**Query Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `search` | string | Search by name |
| `level` | string | Filter by level |
| `offer_type` | string | Filter: `semester`, `annual` |
| `semester` | string | Filter: `first`, `second` |
| `per_page` | integer | Items per page (default: 15) |

**Response:**
```json
{
  "data": [
    {
      "id": 1,
      "name": "Bachelor 3 - First Semester",
      "level": "bachelor_3",
      "offer_type": "semester",
      "semester": "first",
      "price_cents": 50000,
      "modules_count": 5,
      "modules": [
        {"id": 1, "title": "Introduction to Algorithms", "slug": "intro-algorithms"}
      ]
    }
  ]
}
```

### Get Offer
```
GET /admin/offers/{id}
```

### Create Offer
```
POST /admin/offers
```

**Request Body:**
```json
{
  "name": "Bachelor 3 - First Semester",
  "level": "bachelor_3",
  "offer_type": "semester",
  "semester": "first",
  "price_cents": 50000,
  "module_ids": [1, 2, 3]
}
```

### Update Offer
```
PATCH /admin/offers/{id}
```

### Delete Offer
```
DELETE /admin/offers/{id}
```

### Attach Modules to Offer
```
POST /admin/offers/{id}/modules/attach
```

**Request Body:**
```json
{
  "module_ids": [4, 5, 6]
}
```

### Detach Modules from Offer
```
POST /admin/offers/{id}/modules/detach
```

**Request Body:**
```json
{
  "module_ids": [4, 5]
}
```

---

## Modules Management

### List Modules
```
GET /admin/modules
```

**Query Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `search` | string | Search by title or subtitle |
| `tag` | string | Filter by tag(s), comma-separated |
| `is_published` | boolean | Filter by published status |
| `per_page` | integer | Items per page (default: 15) |

### Get Module
```
GET /admin/modules/{id}
```

### Create Module
```
POST /admin/modules
```

**Request Body:**
```json
{
  "title": "Introduction to Algorithms",
  "subtitle": "Learn the fundamentals",
  "description": "A comprehensive course...",
  "level": "bachelor_3",
  "tags": ["algorithms", "computer-science"],
  "estimated_duration_minutes": 600,
  "thumbnail_url": "https://example.com/thumb.jpg",
  "order_index": 1,
  "is_published": false,
  "semester": "first",
  "offer_ids": [1, 2]
}
```

### Update Module
```
PATCH /admin/modules/{id}
```

### Delete Module
```
DELETE /admin/modules/{id}
```

### Get Module Enrollments
```
GET /admin/modules/{id}/enrollments
```

### Get Module Progress Overview
```
GET /admin/modules/{id}/progress
```

**Response:**
```json
{
  "module": {"id": 1, "title": "Introduction to Algorithms"},
  "lessons": [
    {
      "lesson_id": 1,
      "lesson_title": "Getting Started",
      "total_students": 50,
      "completed": 40,
      "in_progress": 8,
      "not_started": 2,
      "avg_watched_pct": 85.5
    }
  ],
  "totals": {
    "total_lessons": 10,
    "total_records": 500,
    "total_completed": 400,
    "total_in_progress": 80
  }
}
```

---

## Lessons Management

### List Module Lessons
```
GET /admin/modules/{module_id}/lessons
```

### Create Lesson
```
POST /admin/modules/{module_id}/lessons
```

**Request Body:**
```json
{
  "title": "Getting Started",
  "content_type": "video",
  "summary": "Introduction to the module",
  "body": "Detailed content...",
  "duration_minutes": 30,
  "order_index": 1,
  "is_published": false
}
```

### Get Lesson
```
GET /admin/lessons/{id}
```

### Update Lesson
```
PATCH /admin/lessons/{id}
```

### Delete Lesson
```
DELETE /admin/lessons/{id}
```

### Get Lesson Progress
```
GET /admin/lessons/{id}/progress
```

### Get Lesson Downloads
```
GET /admin/lessons/{id}/downloads
```

### Get Lesson Asset
```
GET /admin/lessons/{id}/asset
```

### Get Lesson Quiz
```
GET /admin/lessons/{id}/quiz
```

---

## Lesson Resources

Lesson resources are additional files attached to lessons (PDFs, images, documents, audio files, etc.).

### List Lesson Resources
```
GET /admin/lessons/{lesson_id}/resources
```

**Response:**
```json
{
  "data": [
    {
      "id": 1,
      "lesson_id": 5,
      "title": "Lecture Slides",
      "resource_type": "pdf",
      "url": null,
      "storage_path": "lessons/5/resources/abc123.pdf",
      "metadata": {
        "original_name": "Chapter1_Slides.pdf",
        "mime_type": "application/pdf",
        "extension": "pdf",
        "file_size": 2048576,
        "disk": "lesson_assets"
      },
      "order_index": 0,
      "created_at": "2025-11-30T10:00:00Z",
      "updated_at": "2025-11-30T10:00:00Z"
    }
  ]
}
```

### Create Resource (with URL or storage path)
```
POST /admin/lessons/{lesson_id}/resources
```

**Request Body:**
```json
{
  "title": "External Reference",
  "resource_type": "link",
  "url": "https://example.com/resource.pdf",
  "order_index": 1
}
```

### Upload Resource File
```
POST /admin/lessons/{lesson_id}/resources/upload
```

**Request Body:** `multipart/form-data`
| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `file` | file | Yes | The file to upload (max 50MB) |
| `title` | string | No | Resource title (defaults to filename) |
| `resource_type` | string | No | Type: `pdf`, `image`, `audio`, `document`, `other` (auto-detected if omitted) |
| `order_index` | integer | No | Display order |

**Supported File Types:**
- **PDF:** `.pdf`
- **Images:** `.jpg`, `.jpeg`, `.png`, `.gif`, `.webp`, `.svg`
- **Audio:** `.mp3`, `.wav`, `.ogg`, `.m4a`
- **Documents:** `.doc`, `.docx`, `.xls`, `.xlsx`, `.ppt`, `.pptx`, `.txt`

**Response:**
```json
{
  "message": "File uploaded successfully.",
  "resource": {
    "id": 2,
    "lesson_id": 5,
    "title": "Chapter 1 Notes",
    "resource_type": "pdf",
    "url": null,
    "storage_path": "lessons/5/resources/550e8400-e29b-41d4-a716-446655440000.pdf",
    "metadata": {
      "original_name": "chapter1_notes.pdf",
      "mime_type": "application/pdf",
      "extension": "pdf",
      "file_size": 1048576,
      "disk": "lesson_assets"
    },
    "order_index": 1
  }
}
```

### Get Resource
```
GET /admin/resources/{id}
```

### Update Resource
```
PATCH /admin/resources/{id}
```

**Request Body:**
```json
{
  "title": "Updated Title",
  "resource_type": "document",
  "order_index": 2
}
```

### Replace Resource File
```
POST /admin/resources/{id}/replace-file
```

**Request Body:** `multipart/form-data`
| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `file` | file | Yes | The new file to upload (max 50MB) |

**Response:**
```json
{
  "message": "File replaced successfully.",
  "resource": {
    "id": 2,
    "storage_path": "lessons/5/resources/new-uuid.pdf",
    "metadata": {
      "original_name": "updated_notes.pdf",
      "mime_type": "application/pdf",
      "file_size": 2097152,
      "replaced_at": "2025-11-30T12:00:00Z"
    }
  }
}
```

### Delete Resource
```
DELETE /admin/resources/{id}
```

**Note:** This also deletes the file from storage if it exists.

### Reorder Resources
```
POST /admin/lessons/{lesson_id}/resources/reorder
```

**Request Body:**
```json
{
  "resource_ids": [3, 1, 4, 2]
}
```

**Response:**
```json
{
  "message": "Resources reordered successfully.",
  "resources": [...]
}
```

---

## Lesson Assets (Video)

### List Lesson Assets
```
GET /admin/lesson-assets
```

**Query Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `lesson_id` | integer | Filter by lesson |
| `module_id` | integer | Filter by module |
| `transcode_status` | string | Filter: `pending`, `processing`, `ready`, `failed` |
| `per_page` | integer | Items per page (default: 15) |

**Response:**
```json
{
  "data": [
    {
      "id": 1,
      "lesson_id": 5,
      "manifest_path": "lessons/5/master.m3u8",
      "segment_prefix": "lessons/5/segments/segment",
      "duration_seconds": 1800,
      "duration_minutes": 30.0,
      "file_size_mb": 250,
      "checksum": "abc123...",
      "transcode_status": "ready",
      "source_path": "lessons/5/source/video.mp4",
      "thumbnail_path": "lessons/5/thumb.jpg",
      "segment_count": 90,
      "transcode_log": null,
      "lesson": {
        "id": 5,
        "title": "Getting Started",
        "module": {"id": 1, "title": "Introduction"}
      }
    }
  ]
}
```

### Get Asset Statistics
```
GET /admin/lesson-assets/stats
```

**Response:**
```json
{
  "total_assets": 85,
  "ready": 80,
  "pending": 2,
  "processing": 1,
  "failed": 2,
  "total_duration_min": 2550.5,
  "total_size_mb": 12500,
  "avg_duration_min": 30.0,
  "total_segments": 7650
}
```

### Get Failed Assets
```
GET /admin/lesson-assets/failed
```

### Get Pending Assets
```
GET /admin/lesson-assets/pending
```

### Get Asset
```
GET /admin/lesson-assets/{id}
```

### Update Asset
```
PATCH /admin/lesson-assets/{id}
```

**Request Body:**
```json
{
  "transcode_status": "pending",
  "thumbnail_path": "lessons/5/new-thumb.jpg"
}
```

### Delete Asset
```
DELETE /admin/lesson-assets/{id}
```

### Retranscode Asset
```
POST /admin/lesson-assets/{id}/retranscode
```

### Upload Video
```
POST /admin/lessons/{lesson_id}/video
```

**Request Body:** `multipart/form-data`
| Field | Type | Description |
|-------|------|-------------|
| `video` | file | Video file (mp4, webm, quicktime), max 200MB |

**Response (202):**
```json
{
  "message": "Video uploaded successfully. Transcoding has been queued.",
  "asset": {
    "id": 1,
    "lesson_id": 5,
    "source_path": "lessons/5/source/video.mp4",
    "manifest_path": "lessons/5/master.m3u8",
    "segment_prefix": "lessons/5/segments/segment",
    "transcode_status": "pending",
    "thumbnail_path": null,
    "duration_seconds": null,
    "file_size_mb": null,
    "segment_count": 0
  }
}
```

---

### Upload Lesson Thumbnail
```
POST /admin/lessons/{lesson_id}/thumbnail
```

**Request Body:** `multipart/form-data`
| Field | Type | Description |
|-------|------|-------------|
| `thumbnail` | file | Thumbnail image (jpg, png, webp), max 10MB |

**Response (201):**
```json
{
  "message": "Thumbnail uploaded successfully.",
  "asset": {
    "id": 1,
    "lesson_id": 5,
    "thumbnail_path": "lessons/5/thumbnails/uuid.jpg",
    "transcode_status": "missing_source",
    "duration_seconds": null,
    "file_size_mb": null
  }
}
```

**Notes:**
- Admins can upload thumbnails independently of video files
- Thumbnails are stored on MinIO at `lessons/{lesson_id}/thumbnails/{uuid}.{ext}`
- Previous thumbnails are automatically deleted when a new one is uploaded
- The thumbnail is optional but recommended for lesson visibility

---

## Quizzes Management

### Get Lesson Quiz
```
GET /admin/lessons/{lesson_id}/quiz
```

### Create Quiz
```
POST /admin/quizzes
```

**Request Body:**
```json
{
  "lesson_id": 5,
  "title": "Module 1 Assessment",
  "is_mandatory": true,
  "time_limit": 30,
  "passing_score": 70,
  "is_published": false
}
```

### Get Quiz
```
GET /admin/quizzes/{id}
```

### Update Quiz
```
PATCH /admin/quizzes/{id}
```

### Delete Quiz
```
DELETE /admin/quizzes/{id}
```

### Get Quiz Attempts
```
GET /admin/quizzes/{id}/attempts
```

### Get Quiz Statistics
```
GET /admin/quizzes/{id}/stats
```

**Response:**
```json
{
  "quiz": {
    "id": 1,
    "title": "Module 1 Assessment",
    "passing_score": 70
  },
  "total_attempts": 150,
  "unique_students": 120,
  "avg_score": 78.5,
  "min_score": 20,
  "max_score": 100,
  "passed_count": 110,
  "failed_count": 40,
  "pass_rate": 73.3,
  "score_distribution": {
    "0-20": 5,
    "21-40": 10,
    "41-60": 25,
    "61-80": 60,
    "81-100": 50
  }
}
```

---

## Quiz Questions

### Create Question
```
POST /admin/quizzes/{quiz_id}/questions
```

**Request Body:**
```json
{
  "prompt": "What is the time complexity of binary search?",
  "type": "single_choice",
  "order_index": 1,
  "options": [
    {"text": "O(n)", "is_correct": false, "order_index": 0},
    {"text": "O(log n)", "is_correct": true, "order_index": 1},
    {"text": "O(n²)", "is_correct": false, "order_index": 2},
    {"text": "O(1)", "is_correct": false, "order_index": 3}
  ]
}
```

### Update Question
```
PATCH /admin/questions/{id}
```

**Request Body:**
```json
{
  "prompt": "Updated question text",
  "type": "multi_choice",
  "order_index": 2
}
```

### Delete Question
```
DELETE /admin/questions/{id}
```

---

## Quiz Options

### List Question Options
```
GET /admin/questions/{question_id}/options
```

### Create Option
```
POST /admin/questions/{question_id}/options
```

**Request Body:**
```json
{
  "text": "O(n log n)",
  "is_correct": false,
  "order_index": 4
}
```

### Bulk Create Options
```
POST /admin/questions/{question_id}/options/bulk
```

**Request Body:**
```json
{
  "options": [
    {"text": "Option A", "is_correct": false},
    {"text": "Option B", "is_correct": true},
    {"text": "Option C", "is_correct": false}
  ]
}
```

### Reorder Options
```
POST /admin/questions/{question_id}/options/reorder
```

**Request Body:**
```json
{
  "option_ids": [3, 1, 4, 2]
}
```

### Get Option
```
GET /admin/options/{id}
```

### Update Option
```
PATCH /admin/options/{id}
```

### Delete Option
```
DELETE /admin/options/{id}
```

---

## Quiz Attempts

### List Quiz Attempts
```
GET /admin/quiz-attempts
```

**Query Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `student_id` | integer | Filter by student |
| `quiz_id` | integer | Filter by quiz |
| `lesson_id` | integer | Filter by lesson |
| `status` | string | Filter: `in_progress`, `submitted`, `graded` |
| `passed` | boolean | Filter by pass/fail status |
| `from_date` | date | Filter from date |
| `to_date` | date | Filter to date |
| `search` | string | Search by student name/email |
| `per_page` | integer | Items per page (default: 15) |

**Response:**
```json
{
  "data": [
    {
      "id": 1,
      "quiz_id": 5,
      "student_id": 10,
      "status": "graded",
      "score": 85.0,
      "passed": true,
      "started_at": "2025-11-30T10:00:00Z",
      "submitted_at": "2025-11-30T10:25:00Z",
      "duration_sec": 1500,
      "student": {
        "id": 10,
        "full_name": "John Doe",
        "email": "john@example.com"
      },
      "quiz": {
        "id": 5,
        "title": "Module 1 Assessment",
        "passing_score": 70,
        "lesson": {
          "id": 3,
          "title": "Getting Started",
          "module": {"id": 1, "title": "Introduction"}
        }
      }
    }
  ]
}
```

### Get Attempt Statistics
```
GET /admin/quiz-attempts/stats
```

**Response:**
```json
{
  "total_attempts": 800,
  "graded_attempts": 750,
  "in_progress": 30,
  "submitted": 20,
  "attempts_today": 25,
  "attempts_this_week": 120,
  "avg_score": 75.5,
  "unique_students": 200
}
```

### Get Attempt Details
```
GET /admin/quiz-attempts/{id}
```

**Response includes:**
- Full attempt details
- Student information
- Quiz with questions and options
- Student's answers with correct/incorrect indicators

### Update Attempt
```
PATCH /admin/quiz-attempts/{id}
```

**Request Body:**
```json
{
  "score": 90.0,
  "status": "graded"
}
```

### Delete Attempt
```
DELETE /admin/quiz-attempts/{id}
```

---

## Enrollments Management

### List Enrollments
```
GET /admin/enrollments
```

**Query Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `user_id` | integer | Filter by user |
| `module_id` | integer | Filter by module |
| `status` | string | Filter by status |
| `expired` | boolean | Filter expired enrollments |
| `search` | string | Search by user name/email |
| `per_page` | integer | Items per page (default: 15) |

**Response:**
```json
{
  "data": [
    {
      "id": 1,
      "user_id": 10,
      "module_id": 5,
      "status": "active",
      "enrolled_at": "2025-11-01T12:00:00Z",
      "expires_at": "2026-06-30T23:59:59Z",
      "is_expired": false,
      "user": {
        "id": 10,
        "full_name": "John Doe",
        "email": "john@example.com"
      },
      "module": {
        "id": 5,
        "title": "Introduction to Algorithms",
        "slug": "intro-algorithms"
      }
    }
  ]
}
```

### Create Enrollment
```
POST /admin/enrollments
```

**Request Body:**
```json
{
  "user_id": 10,
  "module_id": 5,
  "status": "active",
  "enrolled_at": "2025-11-30T00:00:00Z",
  "expires_at": "2026-06-30T23:59:59Z"
}
```

### Bulk Enroll Users
```
POST /admin/enrollments/bulk
```

**Request Body:**
```json
{
  "user_ids": [10, 11, 12, 13],
  "module_id": 5,
  "status": "active",
  "expires_at": "2026-06-30T23:59:59Z"
}
```

**Response:**
```json
{
  "message": "Enrolled 3 users, skipped 1 (already enrolled)",
  "created": 3,
  "skipped": 1
}
```

### Get Enrollment
```
GET /admin/enrollments/{id}
```

### Update Enrollment
```
PATCH /admin/enrollments/{id}
```

### Delete Enrollment
```
DELETE /admin/enrollments/{id}
```

---

## Payments Management

### List Payments
```
GET /admin/payments
```

**Query Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `user_id` | integer | Filter by user |
| `offer_id` | integer | Filter by offer |
| `status` | string | Filter: `pending`, `paid`, `failed`, `refunded` |
| `provider` | string | Filter by payment provider |
| `from_date` | date | Filter from date |
| `to_date` | date | Filter to date |
| `min_amount` | number | Minimum amount (in currency units, not cents) |
| `max_amount` | number | Maximum amount |
| `search` | string | Search by reference or user |
| `per_page` | integer | Items per page (default: 15) |

**Response:**
```json
{
  "data": [
    {
      "id": 1,
      "user_id": 10,
      "offer_id": 3,
      "amount_cents": 50000,
      "amount": "500.00",
      "provider": "stripe",
      "reference": "pi_123abc",
      "status": "paid",
      "paid_at": "2025-11-30T12:00:00Z",
      "meta": {"stripe_payment_intent_id": "pi_123abc"},
      "user": {
        "id": 10,
        "full_name": "John Doe",
        "email": "john@example.com"
      },
      "offer": {
        "id": 3,
        "name": "Bachelor 3 - Annual",
        "level": "bachelor_3",
        "offer_type": "annual"
      }
    }
  ]
}
```

### Get Payment Statistics
```
GET /admin/payments/stats
```

**Query Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `from_date` | date | Start of period (default: first of month) |
| `to_date` | date | End of period (default: today) |

**Response:**
```json
{
  "total_revenue_cents": 5000000,
  "total_payments": 200,
  "paid_payments": 180,
  "pending_payments": 15,
  "failed_payments": 5,
  "by_provider": [
    {"provider": "stripe", "count": 150, "total_cents": 4000000},
    {"provider": "paypal", "count": 30, "total_cents": 1000000}
  ],
  "period": {
    "from": "2025-11-01",
    "to": "2025-11-30"
  }
}
```

### Create Payment (Manual)
```
POST /admin/payments
```

**Request Body:**
```json
{
  "user_id": 10,
  "offer_id": 3,
  "amount_cents": 50000,
  "provider": "manual",
  "reference": "MANUAL-001",
  "status": "paid",
  "paid_at": "2025-11-30T12:00:00Z",
  "meta": {"note": "Cash payment at office"}
}
```

### Get Payment
```
GET /admin/payments/{id}
```

### Update Payment
```
PATCH /admin/payments/{id}
```

### Delete Payment
```
DELETE /admin/payments/{id}
```

---

## Device Sessions

### List Device Sessions
```
GET /admin/device-sessions
```

**Query Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `user_id` | integer | Filter by user |
| `status` | string | Filter: `active`, `revoked` |
| `device_id` | string | Filter by device ID |
| `search` | string | Search by device name or user |
| `inactive_days` | integer | Filter sessions inactive for X days |
| `per_page` | integer | Items per page (default: 15) |

**Response:**
```json
{
  "data": [
    {
      "id": 1,
      "user_id": 10,
      "device_id": "abc123",
      "device_name": "iPhone 15 Pro",
      "device_info": {
        "os": "iOS 17.1",
        "app_version": "1.5.0"
      },
      "status": "active",
      "is_active": true,
      "last_seen_at": "2025-11-30T12:00:00Z",
      "token_id": 15,
      "user": {
        "id": 10,
        "full_name": "John Doe",
        "email": "john@example.com"
      }
    }
  ]
}
```

### Get Session Statistics
```
GET /admin/device-sessions/stats
```

**Response:**
```json
{
  "total_sessions": 500,
  "active_sessions": 450,
  "revoked_sessions": 50,
  "active_today": 120,
  "active_this_week": 300,
  "inactive_30_days": 25
}
```

### Get Session
```
GET /admin/device-sessions/{id}
```

### Revoke Session
```
POST /admin/device-sessions/{id}/revoke
```

### Bulk Revoke Sessions
```
POST /admin/device-sessions/bulk-revoke
```

**Request Body:**
```json
{
  "session_ids": [1, 2, 3, 4]
}
```

### Delete Session
```
DELETE /admin/device-sessions/{id}
```

---

## Activity Logs

### List Activity Logs
```
GET /admin/activity-logs
```

**Query Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `user_id` | integer | Filter by user |
| `action` | string | Filter by action type |
| `subject_type` | string | Filter by subject type |
| `subject_id` | integer | Filter by subject ID |
| `from_date` | date | Filter from date |
| `to_date` | date | Filter to date |
| `ip` | string | Filter by IP address |
| `search` | string | Search by action or user |
| `per_page` | integer | Items per page (default: 25) |

**Response:**
```json
{
  "data": [
    {
      "id": 1,
      "user_id": 10,
      "action": "lesson.viewed",
      "subject_type": "App\\Models\\Lesson",
      "subject_id": 5,
      "metadata": {"duration_seconds": 1800},
      "ip": "192.168.1.1",
      "user_agent": "Mozilla/5.0...",
      "created_at": "2025-11-30T12:00:00Z",
      "user": {
        "id": 10,
        "full_name": "John Doe",
        "email": "john@example.com"
      }
    }
  ]
}
```

### Get Available Actions
```
GET /admin/activity-logs/actions
```

**Response:**
```json
{
  "actions": [
    "lesson.viewed",
    "quiz.started",
    "quiz.completed",
    "download.started",
    "login",
    "logout"
  ]
}
```

### Get Available Subject Types
```
GET /admin/activity-logs/subject-types
```

### Get Activity Statistics
```
GET /admin/activity-logs/stats
```

**Query Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `from_date` | date | Start of period (default: 30 days ago) |
| `to_date` | date | End of period (default: today) |

**Response:**
```json
{
  "total_logs": 5000,
  "unique_users": 150,
  "by_action": [
    {"action": "lesson.viewed", "count": 2500},
    {"action": "quiz.completed", "count": 800}
  ],
  "by_day": [
    {"date": "2025-11-01", "count": 150},
    {"date": "2025-11-02", "count": 180}
  ],
  "period": {
    "from": "2025-11-01",
    "to": "2025-11-30"
  }
}
```

### Get Log Details
```
GET /admin/activity-logs/{id}
```

---

## Student Progress

### List Progress Records
```
GET /admin/student-progress
```

**Query Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `user_id` | integer | Filter by user |
| `lesson_id` | integer | Filter by lesson |
| `module_id` | integer | Filter by module |
| `status` | string | Filter: `not_started`, `in_progress`, `completed` |
| `search` | string | Search by user name/email |
| `per_page` | integer | Items per page (default: 15) |

**Response:**
```json
{
  "data": [
    {
      "id": 1,
      "user_id": 10,
      "lesson_id": 5,
      "watched_seconds": 1500,
      "watched_pct": 83.3,
      "status": "in_progress",
      "last_viewed_at": "2025-11-30T12:00:00Z",
      "user": {
        "id": 10,
        "full_name": "John Doe",
        "email": "john@example.com"
      },
      "lesson": {
        "id": 5,
        "title": "Getting Started",
        "duration_minutes": 30,
        "module": {"id": 1, "title": "Introduction"}
      }
    }
  ]
}
```

### Get Progress Statistics
```
GET /admin/student-progress/stats
```

**Response:**
```json
{
  "total_records": 2000,
  "completed": 1500,
  "in_progress": 400,
  "not_started": 100,
  "active_today": 50,
  "active_this_week": 200
}
```

### Get Progress Details
```
GET /admin/student-progress/{id}
```

### Update Progress
```
PATCH /admin/student-progress/{id}
```

**Request Body:**
```json
{
  "watched_seconds": 1800,
  "status": "completed",
  "last_viewed_at": "2025-11-30T12:30:00Z"
}
```

### Delete Progress
```
DELETE /admin/student-progress/{id}
```

---

## Student Downloads

### List Downloads
```
GET /admin/student-downloads
```

**Query Parameters:**
| Parameter | Type | Description |
|-----------|------|-------------|
| `user_id` | integer | Filter by user |
| `lesson_id` | integer | Filter by lesson |
| `revoked` | boolean | Filter by revoked status |
| `expired` | boolean | Filter by license expiration |
| `search` | string | Search by device ID or user |
| `per_page` | integer | Items per page (default: 15) |

**Response:**
```json
{
  "data": [
    {
      "id": 1,
      "user_id": 10,
      "lesson_id": 5,
      "device_id": "abc123",
      "license_expires_at": "2025-12-30T23:59:59Z",
      "is_expired": false,
      "last_seen_at": "2025-11-30T12:00:00Z",
      "downloaded_at": "2025-11-25T10:00:00Z",
      "bytes_downloaded": 250000000,
      "bytes_total": 250000000,
      "download_progress": 100.0,
      "revoked_at": null,
      "is_revoked": false,
      "revocation_reason": null,
      "user": {
        "id": 10,
        "full_name": "John Doe",
        "email": "john@example.com"
      },
      "lesson": {
        "id": 5,
        "title": "Getting Started",
        "module": {"id": 1, "title": "Introduction"}
      }
    }
  ]
}
```

### Get Download Statistics
```
GET /admin/student-downloads/stats
```

**Response:**
```json
{
  "total_downloads": 300,
  "active_downloads": 280,
  "revoked_downloads": 20,
  "expired_licenses": 10,
  "downloads_today": 15,
  "downloads_this_week": 50,
  "downloads_this_month": 120,
  "unique_users": 100,
  "unique_lessons": 45
}
```

### Get Download Details
```
GET /admin/student-downloads/{id}
```

### Revoke Download
```
POST /admin/student-downloads/{id}/revoke
```

**Request Body:**
```json
{
  "reason": "License violation detected"
}
```

### Bulk Revoke Downloads
```
POST /admin/student-downloads/bulk-revoke
```

**Request Body:**
```json
{
  "download_ids": [1, 2, 3],
  "reason": "Bulk revocation for security"
}
```

### Delete Download Record
```
DELETE /admin/student-downloads/{id}
```

---

## Error Responses

All endpoints return consistent error responses:

### 400 Bad Request
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "email": ["The email field is required."]
  }
}
```

### 401 Unauthorized
```json
{
  "message": "Unauthenticated."
}
```

### 403 Forbidden
```json
{
  "message": "This action is unauthorized."
}
```

### 404 Not Found
```json
{
  "message": "Resource not found."
}
```

### 409 Conflict
```json
{
  "message": "User is already enrolled in this module"
}
```

### 500 Internal Server Error
```json
{
  "message": "Server Error"
}
```

---

## Pagination

All list endpoints support pagination with the following query parameters:

| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `page` | integer | 1 | Page number |
| `per_page` | integer | 15 | Items per page (max: 100) |

Paginated responses include:
```json
{
  "data": [...],
  "links": {
    "first": "http://api.example.com/admin/users?page=1",
    "last": "http://api.example.com/admin/users?page=10",
    "prev": null,
    "next": "http://api.example.com/admin/users?page=2"
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 10,
    "path": "http://api.example.com/admin/users",
    "per_page": 15,
    "to": 15,
    "total": 150
  }
}
```

---

## Rate Limiting

Admin endpoints use Laravel's default rate limiting. If you exceed the limit, you'll receive:

```json
{
  "message": "Too Many Attempts."
}
```

With headers:
```
Retry-After: 60
X-RateLimit-Limit: 60
X-RateLimit-Remaining: 0
```
