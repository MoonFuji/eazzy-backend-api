# Backend Video Download API - Quick Reference

## Overview
Secure, DRM-lite video download system for Flutter clients with offline playback support.

## Complete Flow in 5 Steps

### 1️⃣ Get Lesson with Download Bundle
```
GET /api/catalog/lessons/{lesson_id}
Header: Authorization: Bearer <token>
Header: X-Device-Id: <device_id>

Response:
{
  "data": {
    "id": 42,
    "title": "Lesson Title",
    "download": {
      "manifest_url": "https://api.example.com/api/lessons/42/manifest",
      "license_token": "eyJ...",
      "license_expires_at": "2025-12-01T12:00:00Z",
      "file_size_mb": 540,
      "duration_seconds": 1800,
      "transcode_status": "ready"
    }
  }
}
```

### 2️⃣ Download Manifest
```
GET /api/lessons/{lesson_id}/manifest
Header: Authorization: Bearer <token>
Header: X-Device-Id: <device_id>

Response: (HLS playlist as text/vnd.apple.mpegurl)
#EXTM3U
#EXT-X-VERSION:3
#EXT-X-KEY:METHOD=AES-128,URI="localkey://lesson/42",IV=0x7677bcd3...
#EXTINF:6.0,
/api/lessons/42/segments/segment_000.ts
...
```

### 3️⃣ Download Segments
```
For each segment in manifest:
  GET /api/lessons/{lesson_id}/segments/{segment_filename}
  Header: Authorization: Bearer <token>
  Header: X-Device-Id: <device_id>
  
  Response: Binary encrypted TS file
```

### 4️⃣ Exchange License Token for Encryption Key
```
POST /api/lessons/{lesson_id}/license
Header: Authorization: Bearer <token>
Header: X-Device-Id: <device_id>
Body: { "license_token": "<from step 1>" }

Response:
{
  "data": {
    "key": "kR0pizlPHnKoV2dW+gO/8w==",
    "iv": "7677bcd3293952acee0e5c4f9c8a1f00",
    "expires_at": "2025-12-01T12:00:00Z",
    "offline_grace_expires_at": "2025-12-08T12:00:00Z",
    "watermark": "User:123 | Device:****abcd"
  }
}
```

### 5️⃣ Mark Download as Complete
```
POST /api/lessons/{lesson_id}/downloads/complete
Header: Authorization: Bearer <token>
Header: X-Device-Id: <device_id>
Body: {
  "bytes_downloaded": 734003200,
  "checksum": "1a79a4d60de6718e8e5b326e338ae533",
  "network_state": "wifi"
}

Response: Download receipt
```

## Key Points

### ✅ What's Important
- **All URLs use `APP_URL`**: No direct MinIO URLs exposed to client
- **Device Session Required**: Every request needs Authorization + X-Device-Id headers
- **Authentication**: Every segment request is validated server-side
- **Manifest Format**: Already correct from server, no client rewriting needed
- **Encryption**: AES-128 with keys stored in secure storage

### ⚠️ Common Mistakes
- ❌ NOT sending X-Device-Id header → 401 Unauthorized
- ❌ Using manifest_url from bundle instead of calling `/manifest` endpoint → will fail
- ❌ Trying to access MinIO directly → will fail (internal hostname)
- ❌ Rewriting manifest URLs → not needed, already correct

### 🔐 Security Features
- Device binding: Same license token won't work on different device
- Root detection: Blocks downloads on rooted/jailbroken devices
- License expiry: Keys expire, need refresh before 7 days
- Offline grace: Can play offline for 7 days after license expires
- Rate limiting: Prevents abuse (60 manifest/min, 120 segments/min)

## Troubleshooting

| Issue | Cause | Solution |
|-------|-------|----------|
| 401 Unauthorized | Missing/invalid token or device ID | Check headers: Authorization, X-Device-Id |
| 403 Forbidden | Device rooted or not enrolled | Check device integrity + enrollment |
| 404 Not Found | Asset not ready or lesson doesn't exist | Ensure lesson published + video transcoded |
| Manifest is null | Asset still transcoding or not entitled | Wait for transcode or verify enrollment |
| Empty manifest URL | Device or session check failed | Verify device_session created correctly |

## Database Tables

### lesson_assets
- Stores encrypted AES keys, IV, manifest path, segment info
- `transcode_status`: 'pending' → 'ready' or 'failed'
- `encrypted_key`: AES key encrypted with LESSON_MASTER_KEY
- `iv`: Hex-encoded IV for all segments

### student_downloads
- Tracks download status per user/device/lesson
- `license_expires_at`: When the key expires
- `license_token_hash`: Hash of the JWT for validation
- `bytes_downloaded`: For progress tracking

## Environment Variables

```
# Encryption
LESSON_MASTER_KEY=<base64 32-byte key>
LICENSE_JWT_SECRET=<32-byte random secret>

# MinIO (Internal - not exposed to client)
MINIO_ENDPOINT=http://minio:9000
MINIO_ROOT_USER=minioadmin
MINIO_ROOT_PASSWORD=minioadmin
LESSON_ASSET_BUCKET=lesson-assets

# FFmpeg
MEDIA_FFMPEG_BINARY=/usr/bin/ffmpeg

# License TTL
MEDIA_DEFAULT_LICENSE_TTL_DAYS=7
MEDIA_OFFLINE_GRACE_DAYS=7
```

## Testing with Postman

1. **Login**: `POST /auth/login` → get `plainTextToken`
2. **Create Module/Lesson**: `POST /admin/modules`, `POST /admin/lessons`
3. **Create Enrollment**: Direct DB insert or via payment flow
4. **Upload Video**: `POST /admin/lessons/{id}/video` (multipart form-data)
5. **Wait for Transcode**: Check `GET /admin/lessons/{id}` for `asset.transcode_status === 'ready'`
6. **Get Download Bundle**: `GET /catalog/lessons/{id}` → should have `download` key
7. **Test Flow**: Follow the 5 steps above with Bearer token + X-Device-Id header
