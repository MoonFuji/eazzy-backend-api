# Eazzy Backend API Documentation

## Base URL
```
http://localhost:8002/api
```

## Authentication
Uses Laravel Sanctum for API authentication. Token policy:
- Single token per user: previous tokens are deleted on login.
- Tokens are created via Sanctum personal access tokens.

# API Documentation — Authentication & User Profile

Base URL: `/api`

## Authentication Endpoints

### 1. Login Endpoint
- **POST** `/auth/login`
- **Body**:
  ```json
  {
    "email": "student@example.com",
    "password": "SecretPass123",
    "device_id": "ios-uuid-12345",
    "device_name": "John's iPhone 15",
    "device_info": {
      "platform": "ios",
      "os_version": "17.2",
      "app_version": "1.4.0"
    }
  }
  ```
  - `device_id` is **required** and uniquely identifies the handset; logging in issues one token per user/device and revokes any existing sessions.
  - `device_name` and `device_info` are optional metadata (objects should be JSON key/value maps).
- **Response 200**:
  ```json
  {
    "token": "string (Sanctum token)",
    "user": {
      "id": "number",
      "full_name": "string or null",
      "email": "string",
      "university_name": "string or null",
      "faculty": "string or null",
      "study_level": "string or null",
      "phone": "string or null",
      "language": "string or null",
      "role": "string",
      "is_active": "boolean",
      "last_login_at": "datetime or null"
    }
  }
  ```
- **Errors**: 401 invalid credentials, 403 email not verified, 422 validation errors

---

### 2. Basic Info Endpoint
- **POST** `/auth/basic-info`
- **Dual Mode**: Works for both authenticated and unauthenticated users
- **Body** (if unauthenticated - all required):
  ```json
  {
    "university_name": "string (required)",
    "fullname": "string (required)",
    "faculty": "string (required)",
    "study_level": "string (required)",
    "language": "string (required, max:10)",
    "device_id": "string (required, max:191)",
    "device_name": "string (optional, max:191)",
    "device_info": {
      "platform": "android",
      "app_version": "1.4.0"
    }
  }
  ```
  - Device fields follow the same rules as `/auth/login`: `device_id` is mandatory so the new user receives a bound session token; `device_name`/`device_info` are optional metadata objects.
- **Body** (if authenticated - all optional):
  ```json
  {
    "university_name": "string (optional)",
    "fullname": "string (optional)",
    "faculty": "string (optional)",
    "study_level": "string (optional)",
    "language": "string (optional)"
  }
  ```
- **Response 200** (authenticated update):
  ```json
  {
    "message": "Basic info updated successfully.",
    "user": {
      "id": "number",
      "university_name": "string",
      "full_name": "string",
      "faculty": "string",
      "study_level": "string",
      "language": "string"
    }
  }
  ```
- **Response 201** (unauthenticated create):
  ```json
  {
    "message": "User created successfully.",
    "token": "string (Sanctum token)",
    "user": {
      "id": "number",
      "university_name": "string",
      "full_name": "string",
      "faculty": "string",
      "study_level": "string",
      "language": "string"
    }
  }
  ```

---

### 3. Email & Password Endpoint
- **POST** `/auth/email-password`
- **Dual Mode**: Works for both authenticated and unauthenticated users
- **Body** (if unauthenticated - email and password required):
  ```json
  {
    "email": "string (required, email format)",
    "password": "string (required, min 8)",
    "phone": "string (optional, max:20)",
    "language": "string (optional, max:10)",
    "device_id": "string (required, max:191)",
    "device_name": "string (optional, max:191)",
    "device_info": {
      "platform": "android",
      "model": "Pixel 9"
    }
  }
  ```
  - Device requirements mirror `/auth/login`: `device_id` is mandatory for issuing the first token; metadata keys are optional.
- **Body** (if authenticated - all optional):
  ```json
  {
    "email": "string (optional)",
    "password": "string (optional, min 8)",
    "phone": "string (optional)",
    "language": "string (optional)"
  }
  ```
- **Response 200** (authenticated update):
  ```json
  {
    "message": "Email, password, phone, and language updated successfully. Verification code sent to your email.",
    "user": {
      "id": "number",
      "email": "string",
      "phone": "string",
      "language": "string"
    }
  }
  ```
- **Response 201** (unauthenticated create):
  ```json
  {
    "message": "User created successfully. Please check your email for verification code.",
    "token": "string (Sanctum token)",
    "user": {
      "id": "number",
      "email": "string",
      "phone": "string",
      "language": "string",
      "role": "string",
      "is_active": "boolean",
      "last_login_at": "datetime or null"
    }
  }
  ```

---

### 3. Learning Objectives Endpoint
- **POST** `/auth/learning-objectives` (Requires Authentication)
- **Body**:
  ```json
  {
    "objectives": [
      "string (required)",
      "string (required)",
      "..."
    ]
  }
  ```
- **Response 200**:
  ```json
  {
    "message": "Learning objectives set successfully.",
    "objectives": [
      "string",
      "string"
    ]
  }
  ```
- **Note**: Replaces all previous objectives.

---

### 4. Resend Email Verification Code
- **POST** `/auth/resend-verification-code` (Throttled: 5 per minute)
- **Body**:
  ```json
  {
    "email": "string (required, email format)"
  }
  ```
- **Response 200**:
  ```json
  {
    "message": "Verification code resent."
  }
  ```
- **Errors**: 422 validation errors

---

### 5. Verify Email with Code
- **POST** `/auth/verify-email` (Throttled: 6 per minute)
- **Body**:
  ```json
  {
    "email": "string (required)",
    "code": "string (required, 4 digits)"
  }
  ```
- **Response 200**:
  ```json
  {
    "message": "Email verified successfully."
  }
  ```
- **Errors**: 404 user not found, 422 invalid/expired code
- **Development**: Use code `1234` to bypass verification in local/development environment

---

## User Profile Endpoints
All profile endpoints require authentication: `Authorization: Bearer <token>`

### 6. Get User Profile
- **GET** `/user` (Protected)
- **Response 200**:
  ```json
  {
    "user": {
      "id": "number",
      "name": "string",
      "email": "string",
      "email_verified_at": "datetime or null",
      "university_name": "string or null",
      "faculty": "string or null",
      "study_level": "string or null",
      "phone": "string or null",
      "language": "string (default: en)"
    }
  }
  ```

---

  ## Catalog & Offers Overview

  ### 7. List Published Modules (Students)
  - **GET** `/catalog/modules`
  - Query parameters: `level`, `tag`, `search`, `per_page`, `include_lessons`
  - Returns paginated module summaries; when `include_lessons=true`, each module embeds published lessons/resources.

  ### 8. Module Detail (Students)
  - **GET** `/catalog/modules/{module}`
  - Returns `404` when the module is unpublished.
  - Response now includes an `offers` array listing semester and annual bundles that unlock the module.

   ### 9. Module Offers
   - **GET** `/catalog/modules/{module}/offers`
   - Provides offer data ordered by `offer_type` then `semester`.
   - Each offer entry includes `modules_count` and a `modules_titles` array (simple list of module names attached to the offer).
   - Useful for checkout flows where the client only needs pricing and a quick summary of included modules.

  ### 10. Mock Checkout (Dev Only)
  - **POST** `/payments/mock-success`
  - Authenticated (Sanctum token + device session middleware)
  - Payload:
    ```json
    {
      "offer_id": 1,
      "provider": "mock" , // optional label, defaults to "mock"
      "reference": "string" , // optional, autogenerated when omitted
      "meta": { "note": "any JSON" }
    }
    ```
  - Behaviour:
    - Creates a `payments` record with status `succeeded` and stores the offer price in `amount_cents`.
    - Enrolls the caller into every module attached to the offer (creates/updates `enrollments`).
    - Returns the payment snapshot plus the list of module IDs that were unlocked.
  - Response 200:
    ```json
    {
      "message": "Payment mocked as succeeded. Access granted.",
      "payment": {
        "id": 12,
        "reference": "MOCK-20251110-ABC123",
        "status": "succeeded",
        "provider": "mock",
        "amount_cents": 32000,
        "paid_at": "2025-11-10T22:55:00+00:00"
      },
      "offer": {
        "id": 3,
        "name": "First Year - Annual",
        "level": "first_year",
        "type": "annual"
      },
      "enrolled_module_ids": [1,2,3]
    }
    ```

  ### 11. Manage Modules (Admins)
  - **POST/PATCH** `/admin/modules`
  - New fields:
    - `semester` (enum: `first`, `second`) stored alongside `level`.
    - Optional `offer_ids` array to manually assign the module to existing offers. Omit to auto-sync semester and annual offers based on level.

  ### 12. Seeded Catalogue Snapshot (Nov 2025)
  - Fresh seeding via `php artisan migrate:fresh --seed` now creates:
    - Ten curated `first_year` modules (five per semester) with lessons/resources.
    - Semester bundle priced at `18,000` DZD and an annual bundle at `32,000` DZD for `first_year`.
    - Additional published modules for `second_year`, `third_year`, and `adult_learning` levels for filtering tests.
  - Test credentials remain `admin@example.com`, `professor@example.com`, `student@example.com` (password `password`).

## Quiz API Overview

### Quiz Management (Admins)
- **POST** `/admin/quizzes` - Create quiz for a lesson
- **PATCH** `/admin/quizzes/{quiz}` - Update quiz
- **GET** `/admin/quizzes/{quiz}` - Show quiz with questions
- **DELETE** `/admin/quizzes/{quiz}` - Delete quiz
- **POST** `/admin/quizzes/{quiz}/questions` - Create question with options
- **PATCH** `/admin/questions/{question}` - Update question
- **DELETE** `/admin/questions/{question}` - Delete question

### Quiz Attempts (Students)
- **POST** `/quizzes/{quiz}/attempts` - Start quiz attempt (requires enrollment)
- **POST** `/quizzes/{quiz}/attempts/{attempt}/answers` - Submit answer
- **POST** `/quizzes/{quiz}/attempts/{attempt}/complete` - Complete attempt and get score
- **GET** `/quizzes/{quiz}/attempts/history` - View attempt history

For detailed documentation including request/response examples, error handling, and business rules, see [quiz-api-endpoints.md](quiz-api-endpoints.md).

## DRM & Offline Downloads

All DRM endpoints require `Authorization: Bearer <token>` plus the `X-Device-Id` header that matches the handset bound during login. Each request flows through the device session middleware, so the API enforces one active device per user.

### Lesson Detail (Download Bundle)
- **GET** `/catalog/lessons/{lesson}`
- **Purpose**: Returns lesson metadata alongside a `download_bundle` node containing the `license_token`, manifest URL placeholder, expected segment count, and total bytes so clients can queue downloads.
- **Response excerpt**:
  ```json
  {
    "data": {
      "id": 42,
      "title": "Micro Economics - Week 3",
      "download_bundle": {
        "license_token": "c15a7c2b...",
        "expected_segments": 182,
        "bytes_total": 734003200,
        "manifest_url": "/api/lessons/42/manifest?format=hls"
      }
    }
  }
  ```

### Proxy Lesson Manifest
- **GET** `/lessons/{lesson}/manifest`
- **Query**: `format=hls` (default). Additional formats (e.g., DASH) will be added later under the same endpoint.
- **Headers**: `Accept: application/vnd.apple.mpegurl`, `Authorization`, `X-Device-Id`.
- **Behaviour**: Generates a short-lived MinIO URL, rewrites the HLS playlist so every `EXTINF` entry points to `/api/lessons/{lesson}/segments/{filename}`, and injects `EXT-X-KEY` tags bound to the current license lease.
- **Errors**: `404` when the lesson is unpublished/missing assets; `409` while transcoding is still running.

### Issue Lesson License
- **POST** `/lessons/{lesson}/license`
- **Body**: `{ "license_token": "tokenFromDownloadBundle" }`
- **Response 200**:
  ```json
  {
    "data": {
      "key": "base64 AES-128",
      "iv": "hex",
      "segment_prefix": "lessons/42/segments/segment",
      "expires_at": "2025-12-01T12:00:00Z",
      "offline_grace_expires_at": "2025-12-08T12:00:00Z",
      "watermark": "User:123 | Device:****abcd"
    }
  }
  ```
- **Notes**: Throttled at 10 req/min; responds with `403` when the device fails integrity checks or the user lacks enrollment.

### Stream Segment via Proxy
- **GET** `/lessons/{lesson}/segments/{segment}` (where `{segment}` matches `segment_\d+\.ts`)
- **Behaviour**: Validates entitlement and the last license heartbeat before proxying the encrypted TS chunk from MinIO. Returns binary `video/mp2t` and emits `404` if the segment was purged.

### Download Completion Telemetry
- **POST** `/lessons/{lesson}/downloads/complete`
- **Body**:
  ```json
  {
    "bytes_downloaded": 734003200,
    "bytes_total": 734003200,
    "checksum": "1a79a4d60de6718e8e5b326e338ae533",
    "network_state": "wifi",
    "notes": "Auto-download while charging"
  }
  ```
- **Purpose**: Records that the offline package was persisted, reconciles quota usage, and can flag mismatched checksums for manual review.

### Testing The Flow With Postman
1. **Authenticate** through `/auth/login` (body includes `device_id`). Store the `token` and `device_id` as Postman variables.
2. **Unlock the lesson** via mock payment or seeded enrollment so download entitlements exist.
3. **Fetch lesson detail** using `/catalog/lessons/{lesson}` to capture `license_token`, manifest URL, and byte counts.
4. **Call the manifest proxy** (`GET /lessons/{lesson}/manifest?format=hls`) to inspect playlist rewrites and confirm signed URLs.
5. **Issue a license** via `/lessons/{lesson}/license` with the token from step 3. Postman can save the AES key/IV for local decrypt tests.
6. **Download segments** iteratively through `/lessons/{lesson}/segments/segment_000.ts`, `/segment_001.ts`, etc. Use Postman's "Save response" to persist them to disk.
7. **Send telemetry** using `/lessons/{lesson}/downloads/complete` with the totals you observed.

> **Do I need the Flutter app?** No—the entire DRM-lite workflow is HTTP-based, so Postman/curl can exercise every step. Flutter is only required to validate on-device UX (background downloads, players, offline storage) once the API endpoints are verified.

## Authentication Flow

### Authentication Flow:
1. **Login** (if user exists): Use `/auth/login` with email/password
2. **Create User**: Use `/auth/basic-info` or `/auth/email-password` (unauthenticated)
3. **Receive Token**: Token is returned immediately upon login/creation
4. **Auto Email Verification**: If using `/auth/email-password`, verification code is sent automatically
5. **Resend Code** (if needed): Use `/auth/resend-verification-code`
6. **Verify Email**: Use `/auth/verify-email` with 4-digit code (or `1234` in dev)
7. **Set Learning Objectives**: Use `/auth/learning-objectives` with token
8. **Update Profile**: Use any endpoint with token for updates

### Example Flow:
```bash
# Step 1: Create user with basic info
POST /api/auth/basic-info
{
  "university_name": "MIT",
  "fullname": "John Doe",
 - **POST** `/api/admin/lessons/{lesson}/video`
 - **Headers**: `Content-Type: multipart/form-data`
 - **Body fields**:
   - `video` (file) → MP4/QuickTime source up to 2 GB (configurable via `upload_max_filesize`).
   - `notes` (optional string) → stored in `lesson_assets.transcode_log` prefix for traceability.
 - **Behaviour**:
   1. Stores the uploaded file on the `lesson_assets` disk under `lessons/{lesson_id}/source/{uuid}.mp4`.
   2. Creates or updates the `lesson_assets` row with `source_path`, sets `transcode_status` to `pending`.
   3. Dispatches the `TranscodeLesson` queued job on the `media` queue for FFmpeg processing.
   4. Returns `202 Accepted` with the asset payload so the dashboard can poll status.
 - **Response 202**:
   ```json
   {
     "data": {
       "lesson_id": 42,
       "source_path": "lessons/42/source/9e3a...mp4",
       "transcode_status": "pending",
       "segment_count": 0
     }
   }
   ```
 - **Errors**: 422 validation errors, 409 when another transcode is already running, 413 for oversized uploads.
  "faculty": "Computer Science",
  "study_level": "Bachelor",
  "language": "en"
}
# Returns: { "token": "...", "user": {...} }

# Step 2: Set learning objectives
POST /api/auth/learning-objectives
Authorization: Bearer <token>
{
  "objectives": ["Learn React", "Master Node.js"]
}

# Step 3: Update email/password
POST /api/auth/email-password
Authorization: Bearer <token>
{
  "email": "john@example.com",
  "password": "SecurePass123"
}
```

---

## General Notes

### Authentication
- Use `Authorization: Bearer <token>` header for protected endpoints.
- Tokens are Sanctum personal access tokens.
- Default mail driver is "log" in development (tokens sent to logs).
- Endpoints that issue tokens (`/auth/login`, `/auth/basic-info`, `/auth/email-password`) require a `device_id`; logging in invalidates prior tokens and revokes older device sessions to enforce one active device per user.

### Error Handling
All errors return JSON with appropriate HTTP status codes:
- **400**: Bad request
- **401**: Unauthenticated
- **403**: Forbidden / Email not verified
- **404**: Not found
- **422**: Validation error (includes error details)
- **429**: Rate limited (throttled)
- **500**: Internal server error

### Database (PostgreSQL)
- Uses migrations for schema management (not schemaless like MongoDB).
- Learning objectives stored in separate `learning_objectives` table with foreign key to users.
- Offers are stored in `offers` (semester/annual) with pivot table `offer_module`; module seeding keeps semester and annual pricing in sync.

---

## Docker Setup

The application runs in Docker containers with automatic database migrations:

- **Database**: PostgreSQL 15 with health checks
- **Cache**: Redis 7 for session and verification code storage
- **Migrations**: Automatically run on container startup
- **Development**: Bind mounts for instant file changes

### Quick Start

```bash
# Start development environment
./dev.sh start

# View logs
./dev.sh logs

# Run migrations manually (if needed)
./dev.sh migrate

# Access container
./dev.sh exec bash
```

## Environment Variables

- `MAIL_*`: Email configuration for notifications
- `CACHE_DRIVER`: Set to `redis` for Redis caching
- `REDIS_HOST`: Redis server host (default: redis)
- `REDIS_PORT`: Redis server port (default: 6379)
