# Professor API Endpoints Documentation

API reference for the Eazzy Backend professor dashboard. All endpoints require authentication via Sanctum and professor role.

**Base URL:** `/api/professor`  
**Required Headers:**
```
Authorization: Bearer {token}
Accept: application/json
```

---

## Table of Contents

1. [Dashboard Summary](#dashboard-summary)
2. [Monthly Revenue](#monthly-revenue)
3. [Enrollment Statistics](#enrollment-statistics)
4. [Modules List](#modules-list)
5. [Module Details](#module-details)

---

## Dashboard Summary

Get an overview of the professor's statistics including total students, revenue, and module counts.

### Endpoint
```
GET /professor/dashboard
```

### Response
```json
{
  "students": {
    "total": 250,
    "new_this_month": 45
  },
  "revenue": {
    "total_cents": 12500000,
    "this_month_cents": 1500000,
    "last_month_cents": 1200000
  },
  "modules": {
    "total": 8,
    "published": 6
  }
}
```

### Response Fields

| Field | Type | Description |
|-------|------|-------------|
| `students.total` | integer | Total unique students enrolled in professor's modules |
| `students.new_this_month` | integer | New unique students enrolled this month |
| `revenue.total_cents` | integer | Total lifetime revenue in centimes |
| `revenue.this_month_cents` | integer | Revenue for current month in centimes |
| `revenue.last_month_cents` | integer | Revenue for previous month in centimes |
| `modules.total` | integer | Total number of modules owned by professor |
| `modules.published` | integer | Number of published modules |

---

## Monthly Revenue

Get detailed monthly revenue breakdown for a specific year.

### Endpoint
```
GET /professor/revenue/monthly
```

### Query Parameters

| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `year` | integer | Current year | Year to get revenue for (2020-2100) |
| `months` | integer | 12 | Number of months to return (1-24) |

### Example Request
```
GET /professor/revenue/monthly?year=2025
```

### Response
```json
{
  "year": 2025,
  "monthly_breakdown": [
    {
      "year": 2025,
      "month": 1,
      "month_name": "January",
      "total_cents": 850000,
      "payment_count": 17
    },
    {
      "year": 2025,
      "month": 2,
      "month_name": "February",
      "total_cents": 920000,
      "payment_count": 19
    },
    {
      "year": 2025,
      "month": 3,
      "month_name": "March",
      "total_cents": 0,
      "payment_count": 0
    }
  ],
  "totals": {
    "revenue_cents": 1770000,
    "payment_count": 36
  }
}
```

### Response Fields

| Field | Type | Description |
|-------|------|-------------|
| `year` | integer | The requested year |
| `monthly_breakdown` | array | Array of 12 months with revenue data |
| `monthly_breakdown[].month` | integer | Month number (1-12) |
| `monthly_breakdown[].month_name` | string | Full month name |
| `monthly_breakdown[].total_cents` | integer | Total revenue for the month in centimes |
| `monthly_breakdown[].payment_count` | integer | Number of payments received |
| `totals.revenue_cents` | integer | Total revenue for the year |
| `totals.payment_count` | integer | Total number of payments |

---

## Enrollment Statistics

Get enrollment statistics for each module owned by the professor.

### Endpoint
```
GET /professor/enrollments/stats
```

### Response
```json
{
  "modules": [
    {
      "id": 1,
      "title": "Introduction to Algorithms",
      "slug": "intro-algorithms",
      "thumbnail_url": "https://cdn.example.com/thumbnails/algo.jpg",
      "is_published": true,
      "level": "bachelor_3",
      "semester": "first",
      "total_enrollments": 85,
      "new_enrollments_this_month": 12,
      "new_enrollments_this_week": 3
    },
    {
      "id": 2,
      "title": "Data Structures",
      "slug": "data-structures",
      "thumbnail_url": "https://cdn.example.com/thumbnails/ds.jpg",
      "is_published": true,
      "level": "bachelor_3",
      "semester": "first",
      "total_enrollments": 72,
      "new_enrollments_this_month": 8,
      "new_enrollments_this_week": 2
    }
  ],
  "totals": {
    "total_enrollments": 157,
    "new_this_month": 20
  }
}
```

### Response Fields

| Field | Type | Description |
|-------|------|-------------|
| `modules` | array | Array of modules with enrollment stats |
| `modules[].id` | integer | Module ID |
| `modules[].title` | string | Module title |
| `modules[].slug` | string | URL-friendly slug |
| `modules[].thumbnail_url` | string | Module thumbnail image URL |
| `modules[].is_published` | boolean | Whether the module is published |
| `modules[].level` | string | Academic level (e.g., `bachelor_3`) |
| `modules[].semester` | string | Semester (`first` or `second`) |
| `modules[].total_enrollments` | integer | Total active enrollments |
| `modules[].new_enrollments_this_month` | integer | New enrollments this month |
| `modules[].new_enrollments_this_week` | integer | New enrollments this week |
| `totals.total_enrollments` | integer | Sum of all enrollments |
| `totals.new_this_month` | integer | Sum of new enrollments this month |

---

## Modules List

Get a paginated list of modules owned by the professor.

### Endpoint
```
GET /professor/modules
```

### Query Parameters

| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `is_published` | boolean | - | Filter by publication status |
| `level` | string | - | Filter by academic level |
| `search` | string | - | Search by title, subtitle, or description |
| `per_page` | integer | 15 | Items per page (1-100) |
| `page` | integer | 1 | Page number |

### Example Request
```
GET /professor/modules?is_published=true&level=bachelor_3&per_page=10
```

### Response
```json
{
  "data": [
    {
      "id": 1,
      "title": "Introduction to Algorithms",
      "slug": "intro-algorithms",
      "subtitle": "Master the fundamentals of algorithmic thinking",
      "description": "A comprehensive course covering...",
      "level": "bachelor_3",
      "semester": "first",
      "tags": ["algorithms", "computer-science"],
      "estimated_duration_minutes": 600,
      "thumbnail_url": "https://cdn.example.com/thumbnails/algo.jpg",
      "order_index": 1,
      "is_published": true,
      "published_at": "2025-09-01T00:00:00Z",
      "created_at": "2025-08-15T10:30:00Z",
      "updated_at": "2025-11-20T14:45:00Z",
      "lessons_count": 12,
      "enrollments_count": 85,
      "lessons": [
        {
          "id": 1,
          "module_id": 1,
          "title": "What are Algorithms?",
          "is_published": true,
          "order_index": 1
        },
        {
          "id": 2,
          "module_id": 1,
          "title": "Big O Notation",
          "is_published": true,
          "order_index": 2
        }
      ]
    }
  ],
  "links": {
    "first": "http://api.example.com/professor/modules?page=1",
    "last": "http://api.example.com/professor/modules?page=1",
    "prev": null,
    "next": null
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 1,
    "path": "http://api.example.com/professor/modules",
    "per_page": 15,
    "to": 1,
    "total": 1
  }
}
```

### Response Fields

| Field | Type | Description |
|-------|------|-------------|
| `data` | array | Array of module objects |
| `data[].id` | integer | Module ID |
| `data[].title` | string | Module title |
| `data[].slug` | string | URL-friendly slug |
| `data[].subtitle` | string | Module subtitle |
| `data[].description` | string | Full description |
| `data[].level` | string | Academic level |
| `data[].semester` | string | Semester |
| `data[].tags` | array | Array of tags |
| `data[].estimated_duration_minutes` | integer | Estimated completion time |
| `data[].thumbnail_url` | string | Thumbnail image URL |
| `data[].order_index` | integer | Display order |
| `data[].is_published` | boolean | Publication status |
| `data[].published_at` | string | Publication timestamp |
| `data[].lessons_count` | integer | Number of lessons |
| `data[].enrollments_count` | integer | Number of enrollments |
| `data[].lessons` | array | Array of lesson summaries |

---

## Module Details

Get detailed information about a specific module owned by the professor.

### Endpoint
```
GET /professor/modules/{id}
```

### Path Parameters

| Parameter | Type | Description |
|-----------|------|-------------|
| `id` | integer | The module ID |

### Response
```json
{
  "module": {
    "id": 1,
    "professor_id": 5,
    "title": "Introduction to Algorithms",
    "slug": "intro-algorithms",
    "subtitle": "Master the fundamentals of algorithmic thinking",
    "description": "A comprehensive course covering sorting, searching, graph algorithms, and more.",
    "level": "bachelor_3",
    "semester": "first",
    "tags": ["algorithms", "computer-science"],
    "estimated_duration_minutes": 600,
    "thumbnail_url": "https://cdn.example.com/thumbnails/algo.jpg",
    "order_index": 1,
    "is_published": true,
    "published_at": "2025-09-01T00:00:00Z",
    "created_at": "2025-08-15T10:30:00Z",
    "updated_at": "2025-11-20T14:45:00Z",
    "lessons_count": 12,
    "enrollments_count": 85,
    "lessons": [
      {
        "id": 1,
        "module_id": 1,
        "title": "What are Algorithms?",
        "slug": "what-are-algorithms",
        "content_type": "video",
        "summary": "Introduction to algorithmic concepts",
        "duration_minutes": 25,
        "order_index": 1,
        "is_published": true,
        "published_at": "2025-09-01T00:00:00Z",
        "created_at": "2025-08-15T11:00:00Z",
        "updated_at": "2025-08-20T09:30:00Z",
        "progress_records_count": 78
      }
    ],
    "offers": [
      {
        "id": 1,
        "name": "Bachelor 3 - First Semester",
        "price_cents": 50000,
        "level": "bachelor_3",
        "offer_type": "semester",
        "semester": "first"
      }
    ]
  },
  "enrollment_trend": {
    "2025-11-01": 3,
    "2025-11-02": 5,
    "2025-11-03": 2,
    "2025-11-05": 4,
    "2025-11-08": 1,
    "2025-11-15": 6,
    "2025-11-20": 3
  }
}
```

### Response Fields

| Field | Type | Description |
|-------|------|-------------|
| `module` | object | Full module object with relationships |
| `module.lessons` | array | All lessons with progress counts |
| `module.lessons[].progress_records_count` | integer | Number of students who viewed this lesson |
| `module.offers` | array | Offers that include this module |
| `enrollment_trend` | object | Daily enrollment counts for the last 30 days |

### Error Response (404)

If the module doesn't exist or doesn't belong to the professor:

```json
{
  "message": "Module not found."
}
```

---

## Error Responses

All endpoints return consistent error responses:

### 401 Unauthorized
```json
{
  "message": "Unauthenticated."
}
```

### 403 Forbidden
```json
{
  "message": "Forbidden."
}
```

Returned when a non-professor user attempts to access these endpoints.

### 404 Not Found
```json
{
  "message": "Module not found."
}
```

### 422 Validation Error
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "year": ["The year must be between 2020 and 2100."]
  }
}
```

### 500 Internal Server Error
```json
{
  "message": "Server Error"
}
```

---

## Rate Limiting

Professor endpoints use Laravel's default rate limiting (60 requests per minute). If you exceed the limit:

```json
{
  "message": "Too Many Attempts."
}
```

Headers:
```
Retry-After: 60
X-RateLimit-Limit: 60
X-RateLimit-Remaining: 0
```
