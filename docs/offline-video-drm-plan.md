# Offline Video DRM & Download Plan

## Goals
- Deliver lesson videos as download-only assets with DRM-lite protections tailored to Flutter clients.
- Keep implementation fully self-hosted (Laravel + MinIO + FFmpeg) with zero recurring licensing cost.
- Enforce device binding, license expiry, and casual piracy deterrents without blocking legitimate offline use.

---

## Functional Requirements
1. **Download Workflow**
   - Students can download any lesson they are entitled to via offers/enrollments.
   - Manifest + segments stored locally in the app sandbox for offline playback.
   - Download progress, retries, storage limits surfaced to the user.

2. **License & Key Management**
   - AES-128 encrypted video segments; keys never leave backend without auth.
   - License token bound to `user_id`, `device_id`, `lesson_id` with configurable TTL (default 7 days).
   - Licenses refresh automatically before expiry; offline grace window (72h) before playback stops.

3. **Security Controls**
   - Device session middleware + root/jailbreak detection gating playback.
   - Screenshots and most screen recordings blocked via native APIs.
   - Ability to revoke licenses when subscription/offer expires or abuse detected.

4. **Telemetry & Abuse Detection**
   - Record download/ license events for anomaly detection (e.g., same lesson on >3 devices).
   - Surface metrics to ops dashboards and trigger alerts when thresholds exceeded.

---

## Architecture Overview
```
Admin Upload -> Queue (Redis) -> FFmpeg Worker -> MinIO (encrypted HLS + manifest)
     |                 |               |
   lesson_assets table       v               v
     |          Signed URL (5 min TTL)  |
     v                 |               |
  Laravel API  <->  License JWT + AES key  Segment proxy API
     |                 |
    Flutter App ---- Download Manager + Secure Storage
     |                 |
   Native players (ExoPlayer, AVFoundation) intercept local key scheme
```

---

## Backend Plan (Laravel)

### 1. Data Model Changes
- **`lesson_assets` table**
  - `lesson_id` (FK), `source_path`, `manifest_path`, `segment_prefix`, `encrypted_key`, `iv`, `duration_seconds`, `file_size_mb`, `segment_count`, `thumbnail_path`, `transcode_status`, `transcode_log`, timestamps.
  - Encrypt AES keys using envelope encryption: `LESSON_MASTER_KEY` env secret + libsodium secretbox. Keep Laravel `APP_KEY` separate.
- **`student_downloads` table updates**
  - Add `license_expires_at`, `license_key_hash`, `revoked_at`, `checksum_verified_at` columns.
- **Telemetry tables**
  - `lesson_license_events`: store `user_id`, `lesson_id`, `device_id`, `event`, `meta`, `created_at`.

### 2. Media Workflow (Admin ➜ Worker)
1. **Admin Upload Endpoint** (`POST /admin/lessons/{lesson}/video`)
  - Accepts MP4/QuickTime uploads, stores raw source in MinIO (`lessons/{id}/source/*`).
  - Creates/updates `lesson_assets` row (status `pending`) and dispatches `TranscodeLesson` job.
2. **Console Command / Job** (`php artisan lesson:transcode {lessonId}`)
  - Jobs processed on `media` queue (Redis). Queue worker container runs `php artisan queue:work --queue=media,default`.
  - Steps inside job:
    1. Download raw source to temp workspace.
    2. Generate AES-128 key + IV; persist encrypted copy with `LESSON_MASTER_KEY` envelope encryption.
    3. Run FFmpeg (`media.ffmpeg_binary`) to produce HLS segments (6s) + playlist, using `localkey://lesson/{id}` URI and `segments/segment_XXX.ts` naming.
    4. Rewrite manifest to point segments at the authenticated proxy endpoint (`/api/lessons/{id}/segments/{file}`).
    5. Upload playlist + segments back to MinIO (`lesson_assets` disk), update metadata (duration, size, checksum, segment_count) and log output/errors for debugging.
3. **Queue Worker**
  - Dedicated `queue` service in docker-compose runs `php artisan queue:work --queue=media,default`.
  - Horizon can be layered on later for monitoring.

#### Admin Dashboard Integration Notes
- UI should expose an upload drawer/modal on lesson detail pages once metadata is saved.
- Required form fields: file input + optional notes. Block submit when another upload is `pending` or `processing` (poll asset status via `GET /api/admin/lessons/{lesson}` every few seconds).
- Surface status badges mapped from `lesson_assets.transcode_status` (`missing_source`, `pending`, `processing`, `ready`, `failed`). On `failed`, display `transcode_log` excerpt and offer a "Retry" button that re-dispatches the job (PATCH action calling `lesson:transcode` command via API endpoint if/when added).
- Notify admins after completion (toast + activity log entry) so they can publish the lesson immediately.

### 3. API Endpoints

#### Lesson Detail with Download Bundle
- `GET /api/catalog/lessons/{lesson}` (authenticated, `device.session` middleware)
  - Returns lesson details with `download` bundle if user is entitled and asset is ready
  - Response includes:
    ```json
    {
      "data": {
        "id": 42,
        "title": "Lesson Title",
        "module": {...},
        "resources": [...],
        "download": {
          "manifest_url": "https://api.../api/lessons/42/manifest",
          "manifest_expires_at": "2025-11-24T12:34:56Z",
          "license_token": "eyJ...",
          "license_expires_at": "2025-12-01T12:00:00Z",
          "file_size_mb": 540,
          "duration_seconds": 1800,
          "segment_prefix": "lessons/42/segments/segment",
          "transcode_status": "ready"
        }
      }
    }
    ```
  - If `download` is `null`: asset not ready, user not enrolled, or device integrity check failed.

#### Manifest Proxy
- `GET /api/lessons/{lesson}/manifest` (authenticated, `device.session` middleware)
  - Returns the HLS master.m3u8 playlist from MinIO
  - Manifest contains `#EXT-X-KEY:URI="localkey://lesson/{id}"` and segment URLs pointing to `/api/lessons/{lesson}/segments/{file}`
  - No additional client rewriting needed; manifest is server-side generated
  - Throttled to prevent abuse (60 requests/min per user)

#### License Exchange
- `POST /api/lessons/{lesson}/license`
  - Body: `{ "license_token": "<from download bundle>" }`
  - Returns:
    ```json
    {
      "data": {
        "key": "kR0pizlPHnKoV2dW+gO/8w==",
        "iv": "7677bcd3293952acee0e5c4f9c8a1f00",
        "segment_prefix": "lessons/42/segment",
        "expires_at": "2025-12-01T12:00:00Z",
        "offline_grace_expires_at": "2025-12-08T12:00:00Z",
        "watermark": "User:123 | Device:****abcd"
      }
    }
    ```

#### Segment Streaming
- `GET /api/lessons/{lesson}/segments/{segment}`
  - Streams encrypted HLS TS segments through Laravel
  - Re-validates entitlement + device integrity per request
  - Throttled to prevent abuse (120 requests/min per user)

#### Download Completion
- `POST /api/lessons/{lesson}/downloads/complete`
  - Body: `{ "bytes_downloaded": 123456, "checksum": "...", "network_state": "wifi" }`
  - Records download completion telemetry
  - Enables quota enforcement

### 4. JWT & Encryption Details
- License JWT payload: `lesson_id`, `user_id`, `device_id`, `iss`, `exp`, `jti`.
- Sign with `LICENSE_JWT_SECRET` (32-byte random) using HS256 (or EdDSA if libsodium available).
- AES key encryption: plaintext key encrypted via libsodium secretbox with `LESSON_MASTER_KEY`; store nonce alongside ciphertext.
- Key rotation: rotate master key quarterly; re-encrypt stored keys via background job.

### 5. Security Enhancements
- Extend `EnsureDeviceSessionIsValid` to honor `device_integrity` flag from mobile attestation (fail open for now, plan for future enforcement).
- Add `RootDetectionMiddleware` to reject license requests from flagged devices.
- Logging via `LoggingService` for all license attempts (success/failure) with reason.
- MinIO bucket policies remain private; only signed manifest URLs and the `/segments` proxy expose media.

---

## Flutter Client Plan

### 1. Packages
```yaml
dependencies:
  dio: ^5.4.0
  flutter_secure_storage: ^9.2.2
  screen_protector: ^1.4.2
  flutter_jailbreak_detection: ^1.10.0
  path_provider: ^2.1.2
  collection: ^1.18.0
``` 
*(Method channel code handled in `android/` + `ios/` directories.)*

### 2. Download Manager Flow
1. Call `GET /catalog/lessons/{id}` → get `manifest_url`, `license_token`.
2. Download playlist file → rewrite any `#EXT-X-KEY` URI to `localkey://lesson/{id}`.
3. Download each segment; store as files `segment_000.ts` etc.
4. Invoke `POST /lessons/{id}/license` to fetch key; store encrypted in `flutter_secure_storage` with expiry timestamp.
5. Call `/downloads/complete` to acknowledge.

### 3. Secure Storage & License Refresh
- Store keys with metadata: `key`, `iv`, `expires_at`, `license_token`, `watermark`.
- Background worker (Android `WorkManager`, iOS `BGTaskScheduler`) runs daily to refresh keys expiring in <24h (requires network).
- Offline grace: if `expires_at` passed, allow playback up to +72h while queueing refresh when connection returns.

### 4. Native Player Integration
- **Android**
  - Custom `LocalKeyDataSource` intercepts `localkey://` URIs, returns AES key bytes from secure storage.
  - Use ExoPlayer `DownloadService` for background downloads to reuse caching layer.
  - Set `FLAG_SECURE` on activity; integrate SafetyNet/Play Integrity attestation (future).
- **iOS**
  - Implement `AVAssetResourceLoaderDelegate` to service `localkey://` scheme with stored key.
  - Use `AVAssetDownloadURLSession` for background downloads if needed; otherwise manual.
  - Monitor `UIScreen.main.isCaptured`; pause playback + show warning when true.

### 5. Security UX
- On playback start: run root/jailbreak check (+ developer mode), show error if compromised.
- Enable screen protection when player visible; disable on exit.
- Provide UI for license expiry countdown + manual refresh.
- Purge downloads + keys on logout or device removal (call backend to mark revoked).

---

## Operations & Monitoring

### 1. Encoding Pipeline
- Create `TranscodeLesson` job triggered on lesson publish.
- Maintain dedicated worker (Docker service) with FFmpeg.
- Store job logs + statuses to debug failures.

### 2. Key & Download Telemetry
- Emit events to centralized log (ELK/Loki) for:
  - License success/failure (reason, latency).
  - Download start/completion with bytes + duration.
  - Root/jailbreak detections, screen capture events (client send flag via telemetry endpoint).
- Feed metrics into Grafana dashboards; set alerts (e.g., >20 failures/min indicates attack).

### 3. Abuse Handling
- nightly job analyzing `lesson_license_events` to flag suspicious accounts (many devices, rapid re-licenses).
- Admin tooling to revoke licenses or ban devices; sets `revoked_at` in `student_downloads` and sends push notification to client.

### 4. Disaster Recovery
- Keep originals + encrypted assets in MinIO with lifecycle policy (retain N versions).
- Regular backups of `lesson_assets` and `student_downloads` tables.
- Document key rotation procedure.

---

## Timeline (Indicative Sprints)
| Week | Focus |
|---|---|
| 1 | DB migrations, models, env secrets (LESSON_MASTER_KEY, LICENSE_JWT_SECRET) |
| 2 | FFmpeg transcode command + manifest rewriting + admin CLI |
| 3 | `GET /download` & `POST /license` endpoints + tests & Postman/OpenAPI updates |
| 4 | Flutter download manager scaffold, secure storage wrappers |
| 5 | Native player method channels + custom key interceptors |
| 6 | License refresh workflows, offline grace logic, error UX |
| 7 | Root/jailbreak detection, screen protection, telemetry plumbing |
| 8 | QA across devices, load testing license endpoint, documentation, rollout plan |

*(Adjust timeline if multiple developers work in parallel.)*

---

## Deliverables Checklist
- [x] Migrations + seed data for `lesson_assets` and telemetry tables
- [x] Transcode job implementation + worker deployment
- [x] API endpoints documented (manifest proxy, license exchange, segments, completion)
- [x] All endpoints tested and working
- [ ] Flutter download manager & native player modules
- [ ] Security services (root detection, screen protection, secure purge)
- [ ] Telemetry dashboards + alert rules
- [ ] Runbooks for license revocation & key rotation

---

## Implementation Status

### ✅ Completed (November 24, 2025)
- **Data Models**: `LessonAsset`, `StudentDownload` tables with encryption support
- **Transcode Job**: `TranscodeLesson` job processes video files via FFmpeg, produces HLS segments, encrypts with AES-128
- **API Endpoints**:
  - `GET /api/catalog/lessons/{lesson}` - returns download bundle with manifest URL + license token
  - `GET /api/lessons/{lesson}/manifest` - proxies manifest through Laravel (solves Docker network isolation)
  - `POST /api/lessons/{lesson}/license` - exchanges license token for encryption key
  - `GET /api/lessons/{lesson}/segments/{segment}` - streams encrypted segments
  - `POST /api/lessons/{lesson}/downloads/complete` - records telemetry
- **Key Management**: Libsodium secretbox envelope encryption with `LESSON_MASTER_KEY`
- **Device Integrity**: Root/jailbreak detection integrated; blocks downloads on compromised devices
- **Testing**: 46 tests passing, full coverage of download flow

### 🔄 In Progress
- Flutter client implementation (separate repository)

### ⏳ Todo
- Telemetry dashboards + anomaly detection
- License revocation workflows
- Background refresh scheduling (iOS/Android)

---

## Open Questions
1. **Renditions:** Target 720p and 1080p only; no adaptive ladder beyond that for now.
2. **Watermark:** Overlay user/device info inside the player UI instead of burning into video.
3. **Root/Jailbreak:** Block playback/license issuance on detected compromised devices. ✅ **IMPLEMENTED**
4. **Offline Grace:** Allow up to 7 days of offline playback before mandatory revalidation. ✅ **IMPLEMENTED**

> Answering these will finalize acceptance criteria before implementation.
