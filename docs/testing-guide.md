# DRM Download Testing Guide

Use this checklist whenever you need to verify the DRM-lite download stack inside Docker. It covers environment prep, container lifecycle, migrations, and PHPUnit execution.

## 1. Prerequisites
- Docker Engine + Compose v2
- Open ports: `8002` (API), `9000/9001` (MinIO), `5432` (Postgres), `6379` (Redis)
- `.env` created from `.env.example`

## 2. Configure Secrets
1. Generate a 32-byte random key for `LESSON_MASTER_KEY` and `LICENSE_JWT_SECRET` (store as `base64:` strings). Example:
   ```bash
   php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
   ```
2. Update `.env` with:
   - `LESSON_MASTER_KEY`
   - `LICENSE_JWT_SECRET`
   - `LESSON_ASSET_BUCKET` (default `lesson-assets`)
   - `MINIO_ROOT_USER` / `MINIO_ROOT_PASSWORD` if you prefer non-default credentials.
3. Optional: set `APP_URL` to `http://localhost:8002` for consistent manifest fallbacks.

## 3. Build & Start Containers
```bash
docker compose pull
# Build PHP image with ffmpeg baked in
docker compose build app
# Bring up supporting services first
docker compose up -d db redis minio
# Run the mc helper to create bucket & policy (auto-runs, but can be forced)
docker compose up -d minio-setup
# Start API + queue worker (media jobs)
docker compose up -d app queue
```
- Verify MinIO console at http://localhost:9001
- Confirm `lesson-assets` bucket exists (should be created by `minio-setup`).

## 4. Run Database Migrations & Seeders
All artisan commands should run inside the app container to keep dependencies consistent.
```bash
# Apply migrations
docker compose run --rm app php artisan migrate --force
# (Optional) seed initial data
docker compose run --rm app php artisan db:seed --force
```
> If you change schema frequently, add `--step` to rollback specific batches.

## 5. Execute Test Suite
### Full Suite
```bash
docker compose run --rm app php artisan test
```

### Focused DRM Tests
```bash
# Admin upload + queue orchestration
docker compose run --rm app php artisan test tests/Feature/Admin/LessonVideoUploadTest.php

# Student download bundle, license exchange, completion + segment proxy
docker compose run --rm app php artisan test tests/Feature/Downloads/LessonDownloadTest.php
docker compose run --rm app php artisan test tests/Feature/Downloads/LessonSegmentTest.php
```
Expected outcomes:
- Storage is faked for `lesson_assets`, so MinIO isn’t required during PHPUnit (SQLite in-memory database handles persistence).
- Admin upload test asserts source file persistence + queued `TranscodeLesson` job dispatch.
- Download tests cover bundle issuance, license redemption, telemetry persistence, and segment proxy authorization.

## 6. Troubleshooting
- **Permission errors (`storage/logs` or `bootstrap/cache`)**: run `docker compose run --rm app chmod -R 775 storage bootstrap/cache` (container user has correct privileges).
- **MinIO healthcheck failing**: ensure no other process is bound to `9000/9001`. Recreate via `docker compose restart minio`.
- **Invalid master key length**: confirm decoded key is 32 bytes; `base64_decode` result size must equal 32.
- **License request rejected**: verify `DeviceSession` records show `is_rooted=false` etc.; tests insert clean metadata via factories.

## 7. Clean Up
```bash
docker compose down --volumes
```
This removes Postgres/Redis/MinIO data; omit `--volumes` to keep persistent lessons/tests data between runs.
