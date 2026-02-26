# Domain Model Reference
_Last updated: 2025-11-12_

This document details the relational model backing the Eazzy backend. Tables are grouped by bounded context with key columns, relationships, and notable constraints.

## 1. Class Diagram Snapshot

```mermaid
classDiagram
    class User {
      +ulid id
      +enum role
      +string email
      +string phone
      +string full_name
      +boolean is_active
      +timestamp last_login_at
    }
    class Profile {
      +ulid user_id
      +string first_name
      +string last_name
      +string avatar_path
      +date birthdate
    }
    class Student {
      +ulid user_id
      +string academic_level
      +string semester
      +timestamp terms_accepted_at
    }
    class Professor {
      +ulid user_id
      +text bio
      +decimal payout_rate
      +enum status
    }
    class Module {
      +bigint id
      +string title
      +string slug
      +string subtitle
      +text description
      +string level
      +json tags
      +integer estimated_duration_minutes
      +string thumbnail_url
      +integer order_index
      +boolean is_published
      +timestamp published_at
    }
    class Lesson {
      +bigint id
      +bigint module_id
      +string title
      +string slug
      +enum content_type
      +text summary
      +longtext body
      +string video_url
      +json metadata
      +integer duration_minutes
      +integer order_index
      +boolean is_published
      +timestamp published_at
    }
    class LessonResource {
      +bigint id
      +bigint lesson_id
      +enum resource_type
      +string title
      +string url
      +string storage_path
      +json metadata
      +integer order_index
    }
    class Quiz {
      +ulid id
      +ulid lesson_id
      +string title
      +integer time_limit
      +integer passing_score
    }
    class QuizQuestion {
      +ulid id
      +ulid quiz_id
      +text prompt
      +enum type
      +integer order_index
    }
    class QuizOption {
      +ulid id
      +ulid question_id
      +text text
      +boolean is_correct
      +integer order_index
    }
    class QuizAttempt {
      +ulid id
      +ulid quiz_id
      +ulid student_id
      +enum status
      +decimal score
      +timestamp started_at
      +timestamp submitted_at
    }
    class QuizAnswer {
      +ulid attempt_id
      +ulid question_id
      +ulid option_id
      +text free_text
    }
    class Offer {
      +ulid id
      +string name
      +string code
      +decimal price
      +integer duration_days
      +enum access_scope
      +enum status
    }
    class OfferItem {
      +ulid id
      +ulid offer_id
      +ulid module_id
    }
    class Payment {
      +ulid id
      +ulid student_id
      +string reference
      +string provider
      +decimal amount
      +string currency
      +enum status
      +timestamp paid_at
    }
    class StudentPackage {
      +ulid id
      +ulid student_id
      +ulid offer_id
      +ulid payment_id
      +timestamp access_starts_at
      +timestamp access_ends_at
      +enum status
    }
    class Enrollment {
      +ulid id
      +ulid student_id
      +ulid module_id
      +enum source
      +timestamp access_starts_at
      +timestamp access_ends_at
      +enum status
    }
    class StudentProgress {
      +ulid student_id
      +ulid lesson_id
      +integer watched_seconds
      +enum status
      +timestamp completed_at
    }
    class StudentDownload {
      +ulid student_id
      +ulid lesson_id
      +string device_id
      +timestamp downloaded_at
      +timestamp expires_at
    }
    class DeviceSession {
      +ulid id
      +ulid user_id
      +string device_id
      +json device_info
      +timestamp last_seen_at
      +enum status
    }
    class ActivityLog {
      +ulid id
      +ulid user_id
      +string action
      +string subject_type
      +ulid subject_id
      +json metadata
      +string ip
      +string user_agent
      +timestamp created_at
    }

    Profile --> User
    Student --> User
    Professor --> User
    Module o-- Lesson
    Lesson o-- LessonResource
    Lesson --> Quiz
    Quiz --> QuizQuestion
    QuizQuestion --> QuizOption
    QuizAttempt --> Quiz
    QuizAttempt --> Student
    QuizAnswer --> QuizAttempt
    Offer --> OfferItem
    OfferItem --> Module
    Payment --> StudentPackage
    StudentPackage --> Offer
    StudentPackage --> Enrollment
    Enrollment --> Module
    StudentProgress --> Lesson
    StudentProgress --> Student
    StudentDownload --> Lesson
    DeviceSession --> User
    ActivityLog --> User
```

## 2. Users & Identity

> **Note:** Diagram attributes are pending refresh after the catalog implementation. Use the table summaries below for the authoritative column definitions.

### `users`
| Column | Type | Notes |
| --- | --- | --- |
| `id` | ULID | Primary key, Sanctum/Passport friendly |
| `role` | ENUM(student, professor, admin) | Scoped permissions |
| `email` | VARCHAR(191) | Unique, indexed |
| `phone` | VARCHAR(32) | Optional, used for contact / BaridiMob |
| `full_name` | VARCHAR(191) | Display name captured during onboarding |
| `password` | VARCHAR(255) | Bcrypt/Argon2 hashed |
| `is_active` | BOOLEAN | Toggle for account suspension |
| `last_login_at` | TIMESTAMP nullable | Helps device security |
| `created_at/updated_at` | TIMESTAMP | Default Laravel timestamps |
| `deleted_at` | TIMESTAMP nullable | Soft deletes enabled |

### `profiles`
| Column | Type | Notes |
| --- | --- | --- |
| `user_id` | ULID FK → `users.id` | Unique 1:1 |
| `first_name`/`last_name` | VARCHAR(100) | Stored separately for personalisation |
| `avatar_path` | VARCHAR(255) nullable | Storage path |
| `birthdate` | DATE nullable | Optional |
| `gender`, `university`, `field_of_study` | VARCHAR | Localised profile fields |
| `created_at/updated_at` | TIMESTAMP | |

### `students`
| Column | Type | Notes |
| --- | --- | --- |
| `user_id` | ULID PK/FK | Non-null |
| `academic_level` | VARCHAR(50) | e.g. Licence, Master |
| `semester` | VARCHAR(25) | |
| `terms_accepted_at` | TIMESTAMP nullable | GDPR/Law 18-07 compliance |

### `professors`
| Column | Type | Notes |
| --- | --- | --- |
| `user_id` | ULID PK/FK | |
| `bio` | TEXT | Public description |
| `experience_years` | TINYINT | Optional |
| `payout_rate` | DECIMAL(5,2) | Platform revenue split |
| `baridi_account` | VARCHAR(64) | Payment info |
| `status` | ENUM(pending, active, suspended) | |

### `device_sessions`
| Column | Type | Notes |
| --- | --- | --- |
| `id` | ULID | |
| `user_id` | ULID FK → `users` | |
| `device_id` | VARCHAR(64) | Hash/fingerprint |
| `device_info` | JSON | Model, OS, app version |
| `last_seen_at` | TIMESTAMP | |
| `status` | ENUM(active, revoked) | |

### `activity_logs`
| Column | Type | Notes |
| --- | --- | --- |
| `id` | ULID | |
| `user_id` | ULID FK | Nullable for system events |
| `action` | VARCHAR(100) | e.g., `module.viewed` |
| `subject_type`/`subject_id` | Polymorphic | Stored for auditing |
| `metadata` | JSON | Extra payload |
| `ip` | VARCHAR(45) | IPv4/IPv6 |
| `user_agent` | VARCHAR(255) | |
| `created_at` | TIMESTAMP | |

## 3. Catalog & Content

> **Refactor note (Oct 2025):** Catalog hierarchy now uses a flat `modules → lessons → lesson_resources` structure. Legacy category and chapter entities exist only for historical analytics and should not be referenced by new features.

### `modules`
| Column | Type | Notes |
| --- | --- | --- |
| `id` | BIGINT | Primary key |
| `title` | VARCHAR(191) | |
| `slug` | VARCHAR(191) unique | |
| `subtitle` | VARCHAR(191) nullable | Secondary headline |
| `description` | TEXT nullable | Detailed overview |
| `level` | VARCHAR(50) | Academic level (e.g. `first_year`, `second_year`) |
| `semester` | VARCHAR(10) nullable | Enum (`first`, `second`) aligned with offers |
| `tags` | JSON nullable | Normalised lowercase list |
| `estimated_duration_minutes` | INTEGER nullable | Whole-module estimate |
| `thumbnail_url` | VARCHAR(2048) nullable | CDN or storage asset |
| `order_index` | INTEGER | Sorting weight |
| `is_published` | BOOLEAN | Publication flag |
| `published_at` | TIMESTAMP nullable | Publication timestamp |
| `created_at/updated_at/deleted_at` | TIMESTAMP | Soft deletes |

### `lessons`
| Column | Type | Notes |
| --- | --- | --- |
| `id` | BIGINT | Primary key |
| `module_id` | BIGINT FK → `modules.id` | |
| `title` | VARCHAR(191) | |
| `slug` | VARCHAR(191) | Unique per module |
| `content_type` | ENUM(text, video, audio, download) | Delivery mode |
| `summary` | TEXT nullable | Short description |
| `body` | LONGTEXT nullable | Rich content payload |
| `video_url` | VARCHAR(2048) nullable | Streaming asset |
| `metadata` | JSON nullable | Flexible attributes (e.g., transcript URL) |
| `duration_minutes` | INTEGER nullable | Suggested runtime |
| `order_index` | INTEGER | |
| `is_published` | BOOLEAN | Publication flag |
| `published_at` | TIMESTAMP nullable | Publication timestamp |
| `created_at/updated_at/deleted_at` | TIMESTAMP | Soft deletes |

### `lesson_resources`
| Column | Type | Notes |
| --- | --- | --- |
| `id` | BIGINT | Primary key |
| `lesson_id` | BIGINT FK → `lessons.id` | |
| `title` | VARCHAR(191) | |
| `resource_type` | ENUM(pdf, video, audio, link, document, other) | |
| `url` | VARCHAR(2048) nullable | External link |
| `storage_path` | VARCHAR(255) nullable | Internal storage reference |
| `metadata` | JSON nullable | Flexible attributes |
| `order_index` | INTEGER | |
| `created_at/updated_at/deleted_at` | TIMESTAMP | Soft deletes |

### `lesson_assets`
| Column | Type | Notes |
| --- | --- | --- |
| `id` | BIGINT | Primary key |
| `lesson_id` | BIGINT FK → `lessons.id` | Unique per lesson |
| `source_path` | VARCHAR(255) nullable | Raw upload stored on MinIO `lesson_assets` disk |
| `manifest_path` | VARCHAR(255) nullable | Final HLS playlist path (`lessons/{lesson}/master.m3u8`) |
| `segment_prefix` | VARCHAR(255) nullable | Folder/prefix for encrypted TS chunks |
| `encrypted_key` | TEXT nullable | AES-128 key encrypted via libsodium secretbox |
| `key_nonce` | TEXT nullable | Secretbox nonce (base64) |
| `iv` | CHAR(32) nullable | Hex IV reused across segments |
| `duration_seconds` | INTEGER nullable | Derived from FFmpeg playlist |
| `file_size_mb` | INTEGER nullable | Rounded source size |
| `segment_count` | INTEGER nullable | Number of TS files |
| `thumbnail_path` | VARCHAR(255) nullable | Optional poster frame |
| `checksum` | VARCHAR(64) nullable | SHA-256 of manifest/segments bundle |
| `transcode_status` | ENUM(missing_source,pending,processing,ready,failed) | Workflow state |
| `transcode_log` | LONGTEXT nullable | Captured FFmpeg output/errors |
| Timestamps | TIMESTAMP | |

## 4. Offers, Payments & Enrollments

### `offers`
| Column | Type | Notes |
| --- | --- | --- |
| `id` | BIGINT | Primary key |
| `name` | VARCHAR(191) | Display label |
| `level` | VARCHAR(50) | Matches module `level` |
| `offer_type` | VARCHAR(20) | Enum via constants (`semester`, `annual`) |
| `semester` | VARCHAR(10) nullable | Required when `offer_type` is `semester` |
| `price_cents` | INTEGER | Stored in centime precision |
| `created_at/updated_at` | TIMESTAMP | |

### `offer_module`
| Column | Type | Notes |
| --- | --- | --- |
| `id` | BIGINT | Primary key |
| `offer_id` | BIGINT FK → `offers.id` | Cascade delete |
| `module_id` | BIGINT FK → `modules.id` | Cascade delete |
| `created_at/updated_at` | TIMESTAMP | |
| Unique | `(offer_id, module_id)` | Prevent duplicate attachments |
### `payments`
| Column | Type | Notes |
| --- | --- | --- |
| `id` | ULID | |
| `student_id` | ULID FK → `students.user_id` | |
| `reference` | VARCHAR(100) unique | Provider reference |
| `provider` | ENUM(baridimob, manual, promo) | |
| `amount` | DECIMAL(10,2) | |
| `currency` | CHAR(3) | |
| `status` | ENUM(initiated, processing, succeeded, failed, refunded) | |
| `meta` | JSON | Raw provider payload |
| `paid_at` | TIMESTAMP nullable | Set on success |
| `terms_accepted_at` | TIMESTAMP nullable | Capture acceptance timestamp |
| `terms_snapshot` | JSON nullable | Store agreed-to conditions text/version |
| Timestamps | Standard | |

### `student_packages`
| Column | Type | Notes |
| --- | --- | --- |
| `id` | ULID | |
| `student_id` | ULID FK | |
| `offer_id` | ULID FK | |
| `payment_id` | ULID FK | Null for free grants |
| `access_starts_at` | TIMESTAMP | |
| `access_ends_at` | TIMESTAMP nullable | |
| `status` | ENUM(active, expired, cancelled) | |
| `terms_snapshot` | JSON nullable | Optional denormalized purchase terms |

### `enrollments`
| Column | Type | Notes |
| --- | --- | --- |
| `id` | ULID | |
| `student_id` | ULID FK | |
| `module_id` | ULID FK | |
| `source` | ENUM(offer, manual, grant) | |
| `access_starts_at` | TIMESTAMP | |
| `access_ends_at` | TIMESTAMP nullable | |
| `status` | ENUM(active, expired, revoked) | |
| `created_by` | ULID FK → `users.id` nullable | Admin override |
| Unique | `(student_id, module_id)` | Prevent duplicates |

## 5. Learning Progress & Offline

### `student_progress`
| Column | Type | Notes |
| --- | --- | --- |
| `student_id` | ULID FK | |
| `lesson_id` | ULID FK | |
| `watched_seconds` | INTEGER | Total watched time |
| `status` | ENUM(not_started, in_progress, completed) | |
| `completed_at` | TIMESTAMP nullable | |
| Primary | Composite `(student_id, lesson_id)` | |

### `student_downloads`
| Column | Type | Notes |
| --- | --- | --- |
| `id` | BIGINT | Primary key |
| `user_id` | ULID FK → `users.id` | Student owner |
| `lesson_id` | BIGINT FK | |
| `device_id` | VARCHAR(64) | Bound device fingerprint |
| `license_token_hash` | CHAR(64) | SHA-256 of issued license token (server-side storage) |
| `license_jti` | VARCHAR(64) | JWT ID for revocation |
| `license_key_hash` | CHAR(64) nullable | Hash of the AES key handed to the client |
| `license_expires_at` | TIMESTAMP | Derived from JWT claims |
| `downloaded_at` | TIMESTAMP nullable | Marked when the manifest fully syncs |
| `last_seen_at` | TIMESTAMP nullable | Recent heartbeat from device |
| `checksum` | CHAR(64) nullable | Reported bundle checksum |
| `checksum_verified_at` | TIMESTAMP nullable | Marked when server validates reported checksum |
| `bytes_downloaded` | BIGINT nullable | Running total from client telemetry |
| `bytes_total` | BIGINT nullable | Expected payload size |
| `network_state` | VARCHAR(32) nullable | wifi / cellular / offline |
| `notes` | TEXT nullable | Client-provided metadata |
| `revoked_at` | TIMESTAMP nullable | Set when device access revoked |
| `revocation_reason` | TEXT nullable | Explanation for audit |
| `deleted_at` | TIMESTAMP nullable | Soft deletes for retention policy |
| Unique | `(user_id, lesson_id, device_id)` | Prevent duplicate active downloads per device |

## 6. Quizzes & Assessments

### `quizzes`
| Column | Type | Notes |
| --- | --- | --- |
| `id` | ULID | |
| `lesson_id` | ULID FK | |
| `title` | VARCHAR(180) | |
| `is_mandatory` | BOOLEAN | |
| `time_limit` | SMALLINT nullable | Seconds |
| `passing_score` | TINYINT | Percentage |

### `quiz_questions`
| Column | Type | Notes |
| --- | --- | --- |
| `id` | ULID | |
| `quiz_id` | ULID FK | |
| `prompt` | TEXT | |
| `type` | ENUM(single_choice, multi_choice, true_false, short_text) | |
| `order_index` | SMALLINT | |

### `quiz_options`
| Column | Type | Notes |
| --- | --- | --- |
| `id` | ULID | |
| `question_id` | ULID FK | |
| `text` | TEXT | |
| `is_correct` | BOOLEAN | |
| `order_index` | SMALLINT | |

### `quiz_attempts`
| Column | Type | Notes |
| --- | --- | --- |
| `id` | ULID | |
| `quiz_id` | ULID FK | |
| `student_id` | ULID FK | |
| `status` | ENUM(in_progress, submitted, graded) | |
| `score` | DECIMAL(5,2) nullable | |
| `started_at` | TIMESTAMP | |
| `submitted_at` | TIMESTAMP nullable | |

### `quiz_answers`
| Column | Type | Notes |
| --- | --- | --- |
| `attempt_id` | ULID FK | |
| `question_id` | ULID FK | |
| `option_id` | ULID nullable | For MCQ |
| `free_text` | TEXT nullable | For short answers |
| Primary | Composite `(attempt_id, question_id)` | |

## 7. Reporting & Payouts (Future Scope)

### `payouts`
| Column | Type | Notes |
| --- | --- | --- |
| `id` | ULID | |
| `professor_id` | ULID FK | |
| `period_start`/`period_end` | DATE | Settlement window |
| `amount` | DECIMAL(10,2) | |
| `status` | ENUM(pending, processing, completed, failed) | |
| `processed_at` | TIMESTAMP nullable | |

## 8. Conventions & Notes
- **Primary Keys**: New commerce/catalog tables currently use auto-incrementing BIGINT IDs; user-related domains continue with ULIDs.
- **Soft Deletes**: Enabled for mutable catalog entities (`modules`, `lessons`, `offers`).
- **Timestamps**: Laravel default `created_at`, `updated_at`; add `deleted_at` where soft deletes.
- **Foreign Keys**: Enforce referential integrity; cascade deletes cautiously (prefer soft delete or manual clean-up for content).
- **Indexing**: Add composite indexes on high-traffic lookups (`enrollments`, `student_progress`, `payments`).
- **JSON Columns**: Use for metadata that may evolve (device details, payment payloads, attachments) but keep critical fields normalized.
- **Enumerations**: Define central constants/enums to prevent drift between backend and mobile app.
- **Device Policy**: Enforce single concurrent device per student via `device_sessions` checks.
- **Localisation**: API responses and notifications must support FR/AR/EN with language preference stored on `users`.
- **Log Retention**: Rotate/purge `activity_logs` after ~30 days, exporting any compliance snapshots first.

Keep this document updated as migrations evolve to maintain alignment between ER diagram, implementation plan, and actual schema.

## 11. API Layer & Controllers Overview

The following diagram links core HTTP controllers (or service classes) to the primary models they orchestrate. Controllers are grouped by bounded context and highlight critical actions to implement.

```mermaid
classDiagram
    class AuthController {
      <<controller>>
      +login()
      +register()
      +logout()
      +refresh()
      +verifyEmail()
      +resetPassword()
    }

    class ModuleController {
      <<controller>>
      +index()
      +show()
      +tree()
    }

    class LessonController {
      <<controller>>
      +show()
      +resources()
      +requestDownload()
    }

    class EnrollmentController {
      <<controller>>
      +index()
      +store()
      +progressUpdate()
    }

    class OfferController {
      <<controller>>
      +index()
    }

    class PaymentController {
      <<controller>>
      +checkout()
      +webhook()
    }

    class QuizController {
      <<controller>>
      +startAttempt()
      +submitAnswer()
      +completeAttempt()
      +history()
    }

    class AdminModuleController {
      <<controller>>
      +index()
      +show()
      +store()
      +update()
      +destroy()
    }

    class AdminLessonController {
      <<controller>>
      +index()
      +show()
      +store()
      +update()
      +destroy()
    }

    class AdminLessonResourceController {
      <<controller>>
      +index()
      +show()
      +store()
      +update()
      +destroy()
    }

    class AdminPaymentController {
      <<controller>>
      +index()
      +refund()
    }

    class ProfessorDashboardController {
      <<controller>>
      +summary()
      +qaInbox()
      +earnings()
    }

    class DeviceController {
      <<controller>>
      +register()
      +destroy()
    }

    AuthController --> User
    DeviceController --> DeviceSession
    ModuleController --> Module
    LessonController --> Lesson
    LessonController --> LessonResource
    EnrollmentController --> Enrollment
    EnrollmentController --> StudentProgress
    OfferController --> Offer
    PaymentController --> Payment
    PaymentController --> StudentPackage
    QuizController --> Quiz
    QuizController --> QuizAttempt
    QuizController --> QuizAnswer
    AdminModuleController --> Module
    AdminModuleController --> Lesson
    AdminLessonController --> Lesson
    AdminLessonResourceController --> LessonResource
    AdminPaymentController --> Payment
    ProfessorDashboardController --> Module
    ProfessorDashboardController --> Payment
```

### Controller Responsibilities (High Level)
- **AuthController / DeviceController**: Authentication, device limits, token lifecycle.
- **Catalog Controllers** (`ModuleController`, `LessonController`): Public-facing read endpoints with entitlement checks.
- **EnrollmentController**: Unlocking logic tying offers/payments to module access and progress tracking.
- **Offer & Payment Controllers**: Pricing discovery and BaridiMob initiation/webhook handling.
- **Quiz Controller Set**: Attempt lifecycle, scoring, analytics.
- **QA Controllers**: Student-professor messaging workflow.
- **LiveSessionController**: Scheduling integration, registration, join links.
- **Admin Controllers**: Secure CRUD for content and payments.
- **ProfessorDashboardController**: Professor-specific insights and Q&A inbox.

Document additional controllers or service layers here as the architecture evolves (e.g., notification dispatchers, DRM services).
