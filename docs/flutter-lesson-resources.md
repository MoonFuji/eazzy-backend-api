# Lesson Resources & Thumbnails API for Flutter

This documentation covers the endpoints for downloading lesson resources (PDFs, images, documents, etc.) and lesson thumbnails in the Flutter app.

## Authentication

All endpoints require authentication via the `Authorization: Bearer {token}` header.

## Endpoints

### Lesson Thumbnails

---

### 1. Get Lesson Thumbnail URL

Get the thumbnail image URL for a lesson. The user must be enrolled in the module that contains this lesson.

```
GET /api/lessons/{lesson_id}/thumbnail
```

**Headers:**
```
Authorization: Bearer {token}
```

**Response (200 OK):**
```json
{
  "thumbnail_url": "/api/lessons/{lesson}/thumbnail/stream",
  "lesson_id": 5,
  "lesson_title": "Why Budgets Matter"
}
```

**Response (404 Not Found):**
```json
{
  "message": "No thumbnail available for this lesson."
}
```

---

### 2. Stream Lesson Thumbnail (Recommended for Flutter)

Stream the thumbnail image directly for display in the Flutter app. This is the **recommended approach** for showing lesson thumbnails in UI.

```
GET /api/lessons/{lesson_id}/thumbnail/stream
```

**Headers:**
```
Authorization: Bearer {token}
```

**Response:** Binary image data with inline disposition
```
Content-Type: image/jpeg (or image/png, image/webp)
Content-Disposition: inline
Cache-Control: public, max-age=86400
```

**Advantages:**
- Direct streaming without downloading to disk
- Cached for 24 hours
- Efficient for displaying in lists and detail views
- Supports JPEG, PNG, and WebP formats

---

### 3. Download Lesson Thumbnail

Download the thumbnail file to local storage. Use this when you need to cache the thumbnail locally for offline access.

```
GET /api/lessons/{lesson_id}/thumbnail/download
```

**Headers:**
```
Authorization: Bearer {token}
```

**Response:** Binary image data with attachment disposition
```
Content-Type: image/jpeg (or image/png, image/webp)
Content-Disposition: attachment; filename="lesson-slug-thumbnail.jpg"
```

---

### Flutter Implementation Example - Thumbnails

```dart
import 'package:flutter/material.dart';
import 'package:cached_network_image/cached_network_image.dart';

class LessonThumbnailWidget extends StatelessWidget {
  final int lessonId;
  final String lessonTitle;
  
  const LessonThumbnailWidget({
    Key? key,
    required this.lessonId,
    required this.lessonTitle,
  }) : super(key: key);
  
  @override
  Widget build(BuildContext context) {
    return FutureBuilder<String?>(
      future: _getThumbnailUrl(context),
      builder: (context, snapshot) {
        if (snapshot.connectionState == ConnectionState.waiting) {
          return Container(
            width: double.infinity,
            height: 200,
            color: Colors.grey[300],
            child: const Center(child: CircularProgressIndicator()),
          );
        }
        
        if (snapshot.hasError || snapshot.data == null) {
          return Container(
            width: double.infinity,
            height: 200,
            color: Colors.grey[300],
            child: Center(
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(Icons.image_not_supported, size: 48, color: Colors.grey[600]),
                  const SizedBox(height: 8),
                  Text('No thumbnail available', style: TextStyle(color: Colors.grey[600])),
                ],
              ),
            ),
          );
        }
        
        final thumbnailUrl = snapshot.data!;
        
        return CachedNetworkImage(
          imageUrl: thumbnailUrl,
          fit: BoxFit.cover,
          width: double.infinity,
          height: 200,
          placeholder: (context, url) => Container(
            color: Colors.grey[300],
            child: const Center(child: CircularProgressIndicator()),
          ),
          errorWidget: (context, url, error) => Container(
            color: Colors.grey[300],
            child: Center(
              child: Icon(Icons.broken_image, size: 48, color: Colors.grey[600]),
            ),
          ),
        );
      },
    );
  }
  
  Future<String?> _getThumbnailUrl(BuildContext context) async {
    try {
      final response = await dio.get(
        '/api/lessons/$lessonId/thumbnail',
      );
      
      if (response.statusCode == 200) {
        return response.data['thumbnail_url'];
      }
    } catch (e) {
      print('Error fetching thumbnail: $e');
    }
    return null;
  }
}
```

**Or use direct streaming URL (simpler approach):**

```dart
CachedNetworkImage(
  imageUrl: 'https://api.example.com/api/lessons/$lessonId/thumbnail/stream',
  fit: BoxFit.cover,
  headers: {
    'Authorization': 'Bearer $token',
  },
)
```

---

## Lesson Resources (PDF, Images, Documents)

### 1. List Lesson Resources

Get all resources attached to a lesson. The user must be enrolled in the module that contains this lesson.

```
GET /api/lessons/{lesson_id}/resources
```

**Headers:**
```
Authorization: Bearer {token}
```

**Response (200 OK):**
```json
{
  "data": [
    {
      "id": 1,
      "title": "Lecture Slides",
      "resource_type": "pdf",
      "file_size": 2048576,
      "mime_type": "application/pdf",
      "order_index": 0,
      "created_at": "2025-11-30T10:00:00Z"
    },
    {
      "id": 2,
      "title": "Exercise Worksheet",
      "resource_type": "pdf",
      "file_size": 512000,
      "mime_type": "application/pdf",
      "order_index": 1,
      "created_at": "2025-11-30T10:05:00Z"
    },
    {
      "id": 3,
      "title": "Diagram",
      "resource_type": "image",
      "file_size": 256000,
      "mime_type": "image/png",
      "order_index": 2,
      "created_at": "2025-11-30T10:10:00Z"
    }
  ]
}
```

**Response Fields:**
| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Resource ID |
| `title` | string | Display title |
| `resource_type` | string | Type: `pdf`, `image`, `audio`, `document`, `link`, `other` |
| `file_size` | integer\|null | Size in bytes (null for external URLs) |
| `mime_type` | string\|null | MIME type (null for external URLs) |
| `order_index` | integer | Display order |
| `created_at` | string | ISO 8601 timestamp |

**Error Response (403 Forbidden):**
```json
{
  "message": "You are not enrolled in this module."
}
```

---

### 2. Get Resource Details

Get details for a specific resource.

```
GET /api/resources/{resource_id}
```

**Response (200 OK):**
```json
{
  "id": 1,
  "title": "Lecture Slides",
  "resource_type": "pdf",
  "file_size": 2048576,
  "mime_type": "application/pdf",
  "order_index": 0,
  "lesson_id": 5,
  "lesson_title": "Getting Started with Algorithms",
  "created_at": "2025-11-30T10:00:00Z"
}
```

---

### 3. Get Download URL (Recommended for Flutter)

Get a temporary, signed download URL for a resource. **This is the recommended approach for Flutter apps.**

```
GET /api/resources/{resource_id}/download-url
```

**Response (200 OK) - For Storage Files:**
```json
{
  "url": "https://minio.example.com/lessons/5/resources/abc123.pdf?X-Amz-Signature=...",
  "expires_in": 3600,
  "file_name": "Lecture_Slides.pdf",
  "mime_type": "application/pdf",
  "file_size": 2048576
}
```

**Response (200 OK) - For External URLs:**
```json
{
  "url": "https://example.com/external-resource.pdf",
  "expires_in": null,
  "file_name": "Lecture_Slides.pdf",
  "mime_type": null,
  "file_size": null
}
```

**Response Fields:**
| Field | Type | Description |
|-------|------|-------------|
| `url` | string | The URL to download the file from |
| `expires_in` | integer\|null | Seconds until URL expires (null for external URLs) |
| `file_name` | string | Suggested filename for saving |
| `mime_type` | string\|null | MIME type of the file |
| `file_size` | integer\|null | Size in bytes (null for external URLs) |

**Note:** The signed URL is valid for 1 hour (3600 seconds) for storage files.

---

### 4. Direct Download

Download a resource file directly through the API. Returns the file content as a download.

```
GET /api/resources/{resource_id}/download
```

**Response:** Binary file content with appropriate headers:
```
Content-Type: application/pdf
Content-Disposition: attachment; filename="Lecture_Slides.pdf"
Content-Length: 2048576
```

**Note:** For large files, prefer using `download-url` endpoint and downloading directly from the storage URL.

---

### 5. Stream Resource

Stream a resource file (useful for viewing PDFs or images in-app without downloading).

```
GET /api/resources/{resource_id}/stream
```

**Response:** Binary file content with inline disposition:
```
Content-Type: application/pdf
Content-Disposition: inline; filename="Lecture_Slides.pdf"
Content-Length: 2048576
```

---

## Flutter Implementation Example

### Using the Download URL (Recommended)

```dart
import 'package:dio/dio.dart';
import 'package:path_provider/path_provider.dart';
import 'dart:io';

class LessonResourceService {
  final Dio _dio;
  final String _baseUrl;
  
  LessonResourceService(this._dio, this._baseUrl);
  
  /// Fetch all resources for a lesson
  Future<List<LessonResource>> getResources(int lessonId) async {
    final response = await _dio.get(
      '$_baseUrl/lessons/$lessonId/resources',
    );
    
    return (response.data['data'] as List)
        .map((json) => LessonResource.fromJson(json))
        .toList();
  }
  
  /// Get a temporary download URL for a resource
  Future<DownloadInfo> getDownloadUrl(int resourceId) async {
    final response = await _dio.get(
      '$_baseUrl/resources/$resourceId/download-url',
    );
    
    return DownloadInfo.fromJson(response.data);
  }
  
  /// Download a resource file to local storage
  Future<File> downloadResource(int resourceId, String fileName) async {
    // Get the temporary download URL
    final downloadInfo = await getDownloadUrl(resourceId);
    
    // Get the downloads directory
    final directory = await getApplicationDocumentsDirectory();
    final filePath = '${directory.path}/resources/$fileName';
    
    // Create directory if needed
    await Directory('${directory.path}/resources').create(recursive: true);
    
    // Download directly from the signed URL (no auth header needed)
    await Dio().download(
      downloadInfo.url,
      filePath,
      onReceiveProgress: (received, total) {
        final progress = (received / total * 100).toStringAsFixed(0);
        print('Download progress: $progress%');
      },
    );
    
    return File(filePath);
  }
}

class LessonResource {
  final int id;
  final String title;
  final String resourceType;
  final int? fileSize;
  final String? mimeType;
  final int orderIndex;
  
  LessonResource({
    required this.id,
    required this.title,
    required this.resourceType,
    this.fileSize,
    this.mimeType,
    required this.orderIndex,
  });
  
  factory LessonResource.fromJson(Map<String, dynamic> json) {
    return LessonResource(
      id: json['id'],
      title: json['title'],
      resourceType: json['resource_type'],
      fileSize: json['file_size'],
      mimeType: json['mime_type'],
      orderIndex: json['order_index'],
    );
  }
  
  String get fileSizeFormatted {
    if (fileSize == null) return 'Unknown';
    if (fileSize! < 1024) return '$fileSize B';
    if (fileSize! < 1024 * 1024) return '${(fileSize! / 1024).toStringAsFixed(1)} KB';
    return '${(fileSize! / (1024 * 1024)).toStringAsFixed(1)} MB';
  }
  
  IconData get icon {
    switch (resourceType) {
      case 'pdf': return Icons.picture_as_pdf;
      case 'image': return Icons.image;
      case 'audio': return Icons.audio_file;
      case 'document': return Icons.description;
      case 'link': return Icons.link;
      default: return Icons.insert_drive_file;
    }
  }
}

class DownloadInfo {
  final String url;
  final int? expiresIn;
  final String fileName;
  final String? mimeType;
  final int? fileSize;
  
  DownloadInfo({
    required this.url,
    this.expiresIn,
    required this.fileName,
    this.mimeType,
    this.fileSize,
  });
  
  factory DownloadInfo.fromJson(Map<String, dynamic> json) {
    return DownloadInfo(
      url: json['url'],
      expiresIn: json['expires_in'],
      fileName: json['file_name'],
      mimeType: json['mime_type'],
      fileSize: json['file_size'],
    );
  }
}
```

### Widget Example

```dart
import 'package:flutter/material.dart';
import 'package:open_file/open_file.dart';

class LessonResourcesWidget extends StatefulWidget {
  final int lessonId;
  
  const LessonResourcesWidget({Key? key, required this.lessonId}) : super(key: key);
  
  @override
  _LessonResourcesWidgetState createState() => _LessonResourcesWidgetState();
}

class _LessonResourcesWidgetState extends State<LessonResourcesWidget> {
  late Future<List<LessonResource>> _resourcesFuture;
  final Map<int, double> _downloadProgress = {};
  
  @override
  void initState() {
    super.initState();
    _resourcesFuture = resourceService.getResources(widget.lessonId);
  }
  
  Future<void> _downloadAndOpen(LessonResource resource) async {
    setState(() => _downloadProgress[resource.id] = 0);
    
    try {
      final file = await resourceService.downloadResource(
        resource.id,
        '${resource.title}.${_getExtension(resource.mimeType)}',
      );
      
      // Open the file with the default app
      await OpenFile.open(file.path);
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Download failed: $e')),
      );
    } finally {
      setState(() => _downloadProgress.remove(resource.id));
    }
  }
  
  String _getExtension(String? mimeType) {
    switch (mimeType) {
      case 'application/pdf': return 'pdf';
      case 'image/png': return 'png';
      case 'image/jpeg': return 'jpg';
      default: return 'file';
    }
  }
  
  @override
  Widget build(BuildContext context) {
    return FutureBuilder<List<LessonResource>>(
      future: _resourcesFuture,
      builder: (context, snapshot) {
        if (snapshot.connectionState == ConnectionState.waiting) {
          return const Center(child: CircularProgressIndicator());
        }
        
        if (snapshot.hasError) {
          return Center(child: Text('Error: ${snapshot.error}'));
        }
        
        final resources = snapshot.data!;
        
        if (resources.isEmpty) {
          return const Center(child: Text('No resources available'));
        }
        
        return ListView.builder(
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          itemCount: resources.length,
          itemBuilder: (context, index) {
            final resource = resources[index];
            final isDownloading = _downloadProgress.containsKey(resource.id);
            
            return ListTile(
              leading: Icon(resource.icon),
              title: Text(resource.title),
              subtitle: Text(resource.fileSizeFormatted),
              trailing: isDownloading
                  ? const SizedBox(
                      width: 24,
                      height: 24,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : IconButton(
                      icon: const Icon(Icons.download),
                      onPressed: () => _downloadAndOpen(resource),
                    ),
            );
          },
        );
      },
    );
  }
}
```

---

## Resource Types

| Type | Description | Common MIME Types |
|------|-------------|-------------------|
| `pdf` | PDF documents | `application/pdf` |
| `image` | Images | `image/jpeg`, `image/png`, `image/gif`, `image/webp` |
| `audio` | Audio files | `audio/mpeg`, `audio/wav`, `audio/ogg` |
| `document` | Office documents | `application/msword`, `application/vnd.openxmlformats-*` |
| `link` | External URL | N/A |
| `other` | Other file types | Various |

---

## Error Handling

| Status | Meaning | Action |
|--------|---------|--------|
| 401 | Unauthenticated | Redirect to login |
| 403 | Not enrolled in module | Show enrollment prompt |
| 404 | Resource not found | Show error message |
| 410 | File no longer exists | Show "resource unavailable" message |
| 500 | Server error | Retry or show error |

---

## Best Practices

1. **Use `download-url` for large files:** The signed URL allows downloading directly from S3/MinIO without going through the API server.

2. **Cache downloaded files:** Store downloaded resources locally to avoid re-downloading.

3. **Show file size:** Display the file size before downloading so users know what to expect.

4. **Handle external URLs:** Resources with `resource_type: "link"` may point to external websites. Consider opening these in an in-app browser.

5. **Check enrollment:** The API returns 403 if the user isn't enrolled. Handle this gracefully in the UI.

6. **Signed URL expiration:** The download URL expires after 1 hour. If a download fails, request a new URL.

---

## Testing

Use these endpoints to test the integration:

```bash
# List resources for lesson 5
curl -X GET "https://api.example.com/api/lessons/5/resources" \
  -H "Authorization: Bearer YOUR_TOKEN"

# Get download URL for resource 1
curl -X GET "https://api.example.com/api/resources/1/download-url" \
  -H "Authorization: Bearer YOUR_TOKEN"

# Download file (using the URL from previous response)
curl -o "file.pdf" "SIGNED_URL_FROM_PREVIOUS_RESPONSE"
```
