# Eazzy Backend API

Laravel 12 API-only backend for a content/learning platform, showcasing **device-scoped auth**, **secure offline delivery (DRM-lite)**, and a **queue-driven media pipeline** running on Docker, PostgreSQL, Redis, and MinIO.

This repository is designed to be read as a production-grade backend sample for technical screeners.

## Tech Stack

- **Framework**: Laravel 12 (PHP 8.2), API-only with Laravel Octane
- **Auth**: Laravel Sanctum, device-bound sessions, email verification, password reset
- **Database**: PostgreSQL
- **Caching & Queues**: Redis (verification codes, queues), long-running `media` queue for transcoding
- **Storage**: MinIO/S3 via Flysystem for private lesson assets and HLS segments
- **Media Pipeline**: FFmpeg via queued jobs for encrypted HLS generation
- **Security**: JWT-based licenses (`firebase/php-jwt`), encrypted media keys (libsodium / Laravel Crypt)
- **Runtime**: Dockerized dev & prod, separate queue worker, Octane for high concurrency

## High-Level Features

- **Authentication**: Registration, login, logout with Laravel Sanctum
- **Email Verification**: 6-digit codes (4-digit in development with bypass)
- **Password Reset**: Secure code-based password reset
- **Redis Caching**: Fast verification code storage
- **Docker**: Containerized development and production environments
- **Catalog Management**: Modules → lessons → resources with admin authoring tooling
- **Student Catalog**: Published module browsing, enrollments, recent progress, and offer discovery
- **Quiz System**: Admin quiz creation with questions/options, student attempts with automatic scoring
- **Offers & Seeding**: Semester/annual bundles generated per level with strong seed data for testing
- **Offline DRM Pipeline**: Admin uploads → FFmpeg transcode job → encrypted HLS stored in MinIO with manifest rewriting and secure segment proxy
- **API Documentation**: Complete API documentation for Flutter integration and admin workflows

## Quick Start

### Development
```bash
# Start development environment with bind mounts
./dev.sh start

# View logs
./dev.sh logs

# Stop environment
./dev.sh stop
```

### Development Features
- **Bind Mounts**: File changes are instantly reflected in the container
- **No Rebuilds**: Edit PHP files directly without rebuilding Docker images
- **Hot Reload**: Laravel Octane automatically reloads on file changes
- **Development Bypass**: Use verification code `1234` for any user

### Available Commands
```bash
./dev.sh start      # Start development environment
./dev.sh stop       # Stop development environment
./dev.sh restart    # Restart development environment
./dev.sh logs       # Show application logs
./dev.sh exec bash  # Access container shell
./dev.sh install    # Install dependencies
./dev.sh migrate    # Run database migrations
./dev.sh clear      # Clear all caches
./dev.sh test       # Run tests
./dev.sh status     # Show container status
```

## API Endpoints

### Authentication & Profile
- `POST /api/auth/login`
- `POST /api/auth/basic-info`
- `POST /api/auth/email-password`
- `POST /api/auth/learning-objectives`
- `POST /api/auth/resend-verification-code`
- `POST /api/auth/verify-email`
- `GET /api/user`

### Catalog (Students)
- `GET /api/catalog/modules`
- `GET /api/catalog/modules/{module}`
- `GET /api/catalog/modules/{module}/offers`
- `GET /api/catalog/my-modules`
- `GET /api/catalog/modules/recent`
- `GET /api/catalog/lessons/{lesson}`

### Quiz System (Students)
- `POST /api/quizzes/{quiz}/attempts`
- `POST /api/quizzes/{quiz}/attempts/{attempt}/answers`
- `POST /api/quizzes/{quiz}/attempts/{attempt}/complete`
- `GET /api/quizzes/{quiz}/attempts/history`

### Admin Authoring
- `GET /api/admin/modules`
- `POST /api/admin/modules`
- `PATCH /api/admin/modules/{module}`
- `DELETE /api/admin/modules/{module}`
- Nested lesson/resource endpoints under `/api/admin/modules/{module}/lessons`
- Quiz management: `/api/admin/quizzes*` endpoints

## Development Environment

### Services
- **App**: Laravel API on port 8002 (includes Octane and queue listeners)
- **Queue Worker**: Dedicated worker consuming the `media,default` queues for transcoding
- **Database**: PostgreSQL on port 5432
- **Redis**: Redis cache + queue on port 6379
- **MinIO**: S3-compatible storage on ports 9000/9001 (lesson assets stay private)

### Environment Variables
```env
APP_ENV=local
APP_DEBUG=true
DB_CONNECTION=pgsql
DB_HOST=db
DB_DATABASE=eazzy_backend
DB_USERNAME=postgres
DB_PASSWORD=password
CACHE_DRIVER=redis
REDIS_HOST=redis
REDIS_PORT=6379
LESSON_MASTER_KEY=base64:...
LICENSE_JWT_SECRET=base64:...
LESSON_ASSET_DISK=lesson_assets
LESSON_LICENSE_TTL_DAYS=7
LESSON_OFFLINE_GRACE_DAYS=7
APP_URL=http://localhost:8002
```

### Bind Mounts
- `./:/var/www/html` - Project files (instant changes)
- `vendor:/var/www/html/vendor` - Composer dependencies
- `composer_cache:/var/www/html/.composer` - Composer cache

## Seed Data

- Run `docker exec eazzy_backend-app-1 php artisan migrate:fresh --seed` for a curated dataset.
- Creates `first_year` semester catalogue (10 modules, priced offers), plus additional demo modules across other levels.
- Demo accounts: `admin@example.com`, `professor@example.com`, `student@example.com` (password `password`).

## Testing

### API Testing
Use the included `test.rest` file with REST client:
- VS Code REST Client extension
- Postman
- Insomnia

### Development Bypass
In local/development environment:
- Use verification code `1234` for any user
- 4-digit codes instead of 6-digit
- Instant verification without email

## Production

### Docker Compose
```bash
# Production build
docker-compose build --no-cache
docker-compose up -d
```

### Environment Setup
```env
APP_ENV=production
APP_DEBUG=false
MAIL_MAILER=smtp
MAIL_HOST=your-smtp-host
MAIL_USERNAME=your-email
MAIL_PASSWORD=your-password
```

## API Documentation

Complete API documentation is available in `docs/api.md` with:
- Request/response formats
- Authentication flows
- Error handling
- Security features
- Module/offer reference and up-to-date Postman collections (see `docs/catalog-module-endpoints.md` and `docs/catalog-postman-collection.json`).
- Quiz system documentation (see `docs/quiz-api-endpoints.md` and `docs/quiz-postman-collection.json`).
- DRM + offline download integration (`docs/offline-video-drm-plan.md`, `docs/flutter-drm-integration.md`).

## Media & DRM Quick Start

1. **Configure Secrets**
	- Set `LESSON_MASTER_KEY` (32-byte base64) and `LICENSE_JWT_SECRET` in `.env`.
	- Point `APP_URL` to the externally reachable host so manifests embed the correct segment proxy URL.
2. **Start Services**
	```bash
	docker compose up -d db redis minio
	docker compose up -d app queue
	```
	The `queue` service runs `php artisan queue:work --queue=media,default` so upload-triggered jobs transcode automatically.
3. **Admin Upload Flow**
	- Admin dashboard calls `POST /api/admin/lessons/{lesson}/video` with multipart form data (`video` file input).
	- Backend stores the raw source video on the `lesson_assets` disk, creates/updates the `lesson_assets` row, and enqueues a `TranscodeLesson` job.
	- Job runs FFmpeg to generate encrypted HLS, rewrites manifests to the `/api/lessons/{lesson}/segments/{file}` proxy, and updates metadata (`duration_seconds`, `segment_count`, `file_size_mb`).
4. **Student Download Flow**
	- `GET /api/catalog/lessons/{lesson}` returns a download bundle with signed manifest URL + license token once the asset is `ready`.
	- `GET /api/lessons/{lesson}/manifest?format=hls` rewrites the playlist so every segment is fetched through the Laravel proxy instead of MinIO.
	- `POST /api/lessons/{lesson}/license` issues the AES key/IV for offline playback.
	- Manifest + segments always flow through authenticated endpoints to keep MinIO objects private.

### Testing The DRM Flow With Postman
You do **not** need the Flutter app to validate the backend. Every hop in the DRM-lite pipeline is exposed via HTTP, so Postman (or curl) can exercise the entire workflow:

1. Authenticate via `/api/auth/login` with `device_id` in the body. Save the returned `token` and the same `device_id` as Postman variables.
2. Unlock the lesson (use seeded data or `POST /api/payments/mock-success`).
3. Fetch `/api/catalog/lessons/{lesson}` to copy the `license_token`, manifest URL, and byte counts.
4. Request `/api/lessons/{lesson}/manifest?format=hls` with headers `Authorization: Bearer {{token}}` and `X-Device-Id: {{device_id}}` to inspect the rewritten playlist.
5. POST `/api/lessons/{lesson}/license` with `{ "license_token": "..." }` to retrieve the AES key/IV; optionally store them in Postman environment variables for local decrypt tests.
6. Iterate `/api/lessons/{lesson}/segments/segment_000.ts` (etc.) to fetch encrypted chunks. Postman can save them to disk for spot checks.
7. POST `/api/lessons/{lesson}/downloads/complete` with the observed byte totals to close out the flow.

The updated Postman collection under `docs/postman_collection.json` already includes these requests and example headers so you can import and run them directly.

See `docs/offline-video-drm-plan.md` for architecture diagrams and `docs/testing-guide.md` for local verification steps.

## Security Features

- **Single Token Policy**: Only one active token per user
- **Email Verification**: Required before login
- **Password Reset**: 6-digit codes with 10-minute expiry
- **Rate Limiting**: Throttling on sensitive endpoints
- **Token Revocation**: All tokens revoked on password reset
- **Email Enumeration Protection**: Password reset always returns success

## License

MIT License
