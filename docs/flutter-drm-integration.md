# Flutter DRM Integration Guide

This document explains how the Flutter client should interact with the new DRM-lite download stack to keep lesson videos available offline while preventing casual leakage. It assumes the backend changes delivered in November 2025 (MinIO-backed HLS, license JWTs, device enforcement) are deployed.

## ⚠️ Important: API URLs Are Public & Accessible

**All endpoints go through the public Laravel API**, not direct MinIO URLs. This means:
- ✅ Manifest is served via `GET /api/lessons/{id}/manifest` (not MinIO direct)
- ✅ Segments are served via `GET /api/lessons/{lesson}/segments/{file}` (not MinIO direct)
- ✅ Works from anywhere: local machine, real devices, emulators, outside Docker network
- ✅ All URLs use the same `APP_URL` base (e.g., `https://api.example.com/api/...`)
- ✅ Device session & authentication checked on every request

This eliminates the old problem of internal Docker hostnames being unreachable from external clients.

## 1. High-Level Flow

```mermaid
sequenceDiagram
    participant F as Flutter App
    participant API as Laravel API
    participant MinIO as MinIO (HLS)

    F->>API: GET /api/catalog/lessons/{id}
    API-->>F: Lesson payload + download bundle (manifest_url, license_token, ttl)
    F->>API: GET /api/lessons/{id}/manifest
    API->>MinIO: Read master.m3u8 from storage
    MinIO-->>API: Manifest bytes
    API-->>F: Manifest with localkey:// URI + segment URLs
    F->>F: Store manifest locally, parse segments
    F->>API: GET /api/lessons/{id}/segments/{segment}
    API->>MinIO: Read encrypted segment
    MinIO-->>API: Segment bytes
    API-->>F: Encrypted TS file
    F->>F: Store segment locally
    F->>API: POST /api/lessons/{id}/license {license_token}
    API-->>F: AES key, IV, expiry, watermark
    F->>F: Store key in secure storage (device-scoped)
    F->>API: POST /api/lessons/{id}/downloads/complete {...}
    API-->>F: Download receipt
```

Key invariants:
- License tokens are device-bound; never share them across devices
- AES keys are never persisted in plaintext; encrypt at rest using OS secure storage
- HLS manifest already references `localkey://lesson/{id}` URI (generated server-side)
- Segment URLs in manifest are authenticated Laravel endpoints (not MinIO direct URLs)
- When offline, playback is allowed until `offline_grace_expires_at` provided by the license endpoint

## 2. API Contracts

### 2.1 Lesson Detail with Download Block
`GET /api/catalog/lessons/{lesson}` (authenticated, `device.session` middleware)

Relevant response fragment:
```json
{
  "data": {
    "id": 42,
    "title": "Bond Pricing Basics",
    "download": {
      "manifest_url": "https://api.example.com/api/lessons/42/manifest",
      "manifest_expires_at": "2025-11-24T12:34:56Z",
      "license_token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
      "license_expires_at": "2025-12-01T12:00:00Z",
      "file_size_mb": 540,
      "duration_seconds": 1800,
      "segment_prefix": "lessons/42/segments/segment",
      "transcode_status": "ready"
    }
  }
}
```
If `download` is `null`, the student is either not entitled, the asset is still transcoding, or the device integrity check failed.

### 2.2 Manifest Retrieval
`GET /api/lessons/{lesson}/manifest` (authenticated, `device.session` middleware)

Returns the HLS master playlist (text/vnd.apple.mpegurl):
```
#EXTM3U
#EXT-X-VERSION:3
#EXT-X-TARGETDURATION:6
#EXT-X-MEDIA-SEQUENCE:0
#EXT-X-KEY:METHOD=AES-128,URI="localkey://lesson/42",IV=0x7677bcd3293952acee0e5c4f9c8a1f00
#EXTINF:6.0,
/api/lessons/42/segments/segment_000.ts
#EXTINF:6.0,
/api/lessons/42/segments/segment_001.ts
...
#EXT-X-ENDLIST
```

**Key points:**
- `#EXT-X-KEY:URI="localkey://lesson/{id}"` tells the player to fetch the key locally (from secure storage)
- IV is included in the manifest for all segments
- Segment URLs are absolute paths to the Laravel segment proxy API
- No need for client-side manifest rewriting
### 2.3 License Exchange
`POST /api/lessons/{lesson}/license`

Body:
```json
{ "license_token": "<token from download bundle>" }
```

Response:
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

### 2.4 Download Completion Telemetry`POST /api/lessons/{lesson}/downloads/complete`

Body example:
```json
{
  "bytes_downloaded": 734003200,
  "bytes_total": 734003200,
  "checksum": "1a79a4d60de6718e8e5b326e338ae533",
  "network_state": "wifi",
  "notes": "Auto-download while charging"
}
```

Response includes a sanitized copy of the server’s `student_downloads` row (IDs, timestamps).

## 3. Flutter Architecture

### 3.1 Packages (pubspec.yaml)
```yaml
dependencies:
  dio: ^5.4.0
  flutter_secure_storage: ^9.2.2
  path_provider: ^2.1.2
  screen_protector: ^1.4.2
  flutter_jailbreak_detection: ^1.10.0
  workmanager: ^0.5.2   # background refresh Android
  flutter_background_fetch: ^1.2.3  # iOS equivalent
  collection: ^1.18.0
  freezed_annotation: ^2.4.1

dev_dependencies:
  build_runner: any
  freezed: any
```

### 3.2 Directory Structure
```
lib/
 ├─ api/
 │   ├─ lesson_api.dart
 │   └─ download_dto.dart
 ├─ data/
 │   ├─ download_repository.dart
 │   └─ secure_storage.dart
 ├─ domain/
 │   └─ models.dart
 ├─ download/
 │   ├─ download_manager.dart
 │   ├─ hls_manifest_rewriter.dart
 │   └─ license_refresher.dart
 ├─ playback/
 │   ├─ local_key_data_source.dart (Android)
 │   └─ resource_loader_delegate.swift (iOS)
 └─ ui/
     └─ screens/... 
```

## 4. Networking Layer

Example `LessonApi` using Dio:
```dart
class LessonApi {
  LessonApi(this._dio);

  final Dio _dio;

  Future<LessonDownloadBundle?> fetchLesson(int lessonId) async {
    final response = await _dio.get('/api/catalog/lessons/$lessonId');
    final download = response.data['data']['download'];
    return download == null ? null : LessonDownloadBundle.fromJson(download);
  }

  Future<LicensePayload> redeemLicense(int lessonId, String token) async {
    final response = await _dio.post(
      '/api/lessons/$lessonId/license',
      data: {'license_token': token},
    );
    return LicensePayload.fromJson(response.data['data']);
  }

  Future<void> markComplete(int lessonId, DownloadStats stats) async {
    await _dio.post('/api/lessons/$lessonId/downloads/complete', data: stats.toJson());
  }
}
```
Ensure every request includes:
- `Authorization: Bearer <Sanctum token>`
- `X-Device-Id` header (if your middleware relies on it).

## 5. Download Manager Implementation

### 5.1 Manifest Handling
1. Call `GET /api/lessons/{id}/manifest` to fetch the HLS playlist from the server
2. The manifest is already properly formatted by the server with:
   - `#EXT-X-KEY:URI="localkey://lesson/{id}"` pointing to local secure storage
   - Segment URLs pointing to `/api/lessons/{lesson}/segments/{segment}` (authenticated proxy endpoints)
3. **No client-side manifest rewriting needed** - save the manifest as-is to local storage
4. Store locally under: `/lesson_downloads/{lessonId}/master.m3u8`

**Important:** The manifest returned from the server is already in the correct format. Unlike older approaches, you do NOT need to rewrite segment URLs or key URIs - the server handles all of that.

### 5.2 Segment Downloads
Download each segment using the authenticated proxy endpoint (already referenced in the manifest):
```dart
// Download segment from authenticated Laravel endpoint
await _dio.download(
  '/api/lessons/$lessonId/segments/$segmentFilename',
  '$downloadPath/$segmentFilename',
  onReceiveProgress: (received, total) {
    // Update UI with progress
  }
);
```

Store files under:
```
/lesson_downloads/{lessonId}/segment_000.ts
/lesson_downloads/{lessonId}/segment_001.ts
```

Keep a local manifest of completed segments (SQLite table or JSON file) to enable resume-on-retry for partial downloads.

### 5.3 Secure Storage Schema
`flutter_secure_storage` key format:
```
lesson:<lessonId>:device:<deviceId> => {
  "key": "base64...",
  "iv": "hex...",
  "expires_at": "ISO",
  "offline_grace_expires_at": "ISO",
  "license_token": "...",
  "segment_prefix": "...",
  "watermark": "..."
}
```
Store the key as-is; OS secure storage encrypts it at rest. Do not add additional encryption layers.

## 6. License Management

### 6.1 Initial Redemption
- After manifest download, immediately invoke `POST /license`.
- Validate system integrity before calling (see §7). If the device is rooted, block playback locally too.

### 6.2 Auto-Refresh
Use WorkManager/Background Fetch to run daily:
```dart
Future<void> refreshExpiringLicenses() async {
  final now = DateTime.now().toUtc();
  final soon = now.add(const Duration(hours: 24));
  for (final license in await storage.allLicenses()) {
    if (license.expiresAt.isBefore(soon)) {
      final payload = await _api.redeemLicense(license.lessonId, license.licenseToken);
      await storage.save(license.lessonId, payload);
    }
  }
}
```
- If offline, skip refresh and rely on `offline_grace_expires_at`.
- On app launch, surface warnings for licenses nearing expiry (<48h remaining).

## 7. Device Integrity Checks

Before any download or playback:
```dart
Future<bool> isDeviceTrusted() async {
  final jailbroken = await FlutterJailbreakDetection.jailbroken;
  final devMode = await FlutterJailbreakDetection.developerMode;
  final screenCapture = await ScreenProtector.checkScreenshot();
  if (jailbroken || devMode) {
    return false;
  }
  ScreenProtector.preventScreenshotOn();
  if (screenCapture) {
    // alert user and pause playback
  }
  return true;
}
```
Send integrity metadata to backend via headers or `device_info` when logging in so `DeviceSession` stores `is_rooted`/`is_emulator` flags used server-side.

## 8. Playback Integration

### 8.1 Android (ExoPlayer)
- Create a custom `DataSource` handling `localkey://` requests.
- Register with `DefaultHttpDataSource.Factory` used by ExoPlayer downloads.

```kotlin
class LocalKeyDataSource(
    private val context: Context,
    private val storage: LicenseStorage
) : DataSource {
    override fun open(dataSpec: DataSpec): Long {
        val uri = dataSpec.uri.toString()
        if (!uri.startsWith("localkey://lesson/")) throw IOException("Unsupported URI")
        val lessonId = uri.substringAfterLast('/')
        val key = storage.getKey(lessonId)
        buffer = ByteArrayInputStream(Base64.decode(key, Base64.DEFAULT))
        return buffer.available().toLong()
    }
    // implement read/close...
}
```

Wire into ExoPlayer download service to ensure offline playback reads the stored key.

### 8.2 iOS (AVFoundation)
- Implement `AVAssetResourceLoaderDelegate` to intercept `localkey://` scheme.
- Return key bytes from secure storage.

```swift
class LocalKeyResourceLoader: NSObject, AVAssetResourceLoaderDelegate {
    let storage: LicenseStorage

    func resourceLoader(_ loader: AVAssetResourceLoader,
                        shouldWaitForLoadingOfRequestedResource loadingRequest: AVAssetResourceLoadingRequest) -> Bool {
        guard let url = loadingRequest.request.url,
              url.scheme == "localkey",
              let lessonId = url.pathComponents.last,
              let keyData = storage.key(for: lessonId) else {
            loadingRequest.finishLoading(with: NSError(domain: "drm", code: -1))
            return false
        }
        loadingRequest.dataRequest?.respond(with: keyData)
        loadingRequest.finishLoading()
        return true
    }
}
```

### 8.3 Watermark Overlay
- Render `watermark` string in the video player UI (semi-transparent label pinned to a corner, alternating alpha every few seconds).

## 9. Offline Behavior Matrix

| Condition | Allowed? | UX | Server Call |
|-----------|----------|----|-------------|
| Online, license valid | ✅ | Normal playback | Refresh key daily |
| Online, license expired but grace not reached | ⚠️ | Force refresh before playback | Redeem license immediately |
| Offline, license expired but within grace | ✅ | Show "Offline mode, expires in X days" | Queue refresh job |
| Offline, grace exceeded | ❌ | Block playback, prompt to reconnect | N/A |
| Rooted/Jailbroken detected | ❌ | Block downloads/playback | N/A |

## 10. Telemetry Hooks
- On every download completion → `POST /downloads/complete` (already covered).
- Optional future endpoints:
  - `/api/lessons/{lesson}/heartbeat` for periodic playback heartbeats.
  - `/api/devices/{id}/telemetry` for integrity events (screen recording, etc.).

## 11. Testing Checklist
1. Fresh install, request download while online → ensure manifest & segments saved.
2. Toggle airplane mode → playback still works until grace window expires.
3. Change device time backwards/forwards → ensure expiry uses UTC timestamps; do not rely on system clock alone.
4. Root/jailbreak simulator → verify app blocks flow before hitting API.
5. Credential removal (logout) → purge secure storage entries and downloaded segments.
6. Multi-device: attempt to copy secure storage file; key is device-bound due to OS enclave, so playback should fail on second device.

## 12. Edge Cases & Recovery
- **Manifest URL expired before download finishes**: call `GET /lessons/{id}` again to obtain a fresh bundle (license token refreshes automatically).
- **License token mismatch**: occurs if secure storage entry corrupted; delete entry, fetch new bundle, redownload.
- **Partial downloads**: maintain checksum per segment so you can resume without redownloading everything.
- **App killed mid-download**: ExoPlayer DownloadService / iOS background session handles retries; ensure local DB persists state.

---
Following this guide ensures the Flutter client respects backend security expectations while delivering a smooth offline video experience. Coordinate with backend engineers whenever you introduce new telemetry fields or change download patterns to keep abuse detection accurate.
