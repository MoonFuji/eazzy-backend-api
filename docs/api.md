# Eazzy Backend API Documentation

## Base URL
```
http://localhost:8002/api
```

## Authentication
Uses Laravel Sanctum for API authentication. Token policy
 - Single token per user: previous tokens are deleted on login.
 - Tokens are created via Sanctum personal access tokens.

# API Documentation — Authentication & User Profile

Base URL: `/api`

## Authentication Endpoints

### 1. Register
- **POST** `/register`
- **Body**:
  ```json
  {
    "name": "string (required)",
    "email": "string (required, email format)",
    "password": "string (required, min 8)"
  }
  ```
- **Response 201**:
  ```json
  {
    "message": "Registered. Please check your email for verification code."
  }
  ```
- **Errors**: 422 validation errors

---

### 2. Verify Email
- **POST** `/email/verify`
- **Body**:
  ```json
  {
    "email": "string (required)",
    "code": "string (required, 4-6 digits)"
  }
  ```
- **Response 200**:
  ```json
  {
    "message": "Email verified successfully."
  }
  ```
- **Errors**: 422 invalid/expired code, 404 user not found

---

### 3. Resend Verification Code
- **POST** `/email/resend` (Throttled: 5 per minute)
- **Body**:
  ```json
  {
    "email": "string (required)"
  }
  ```
- **Response 200**:
  ```json
  {
    "message": "Verification code resent."
  }
  ```

---

### 4. Login
- **POST** `/login`
- **Body**:
  ```json
  {
    "email": "string (required)",
    "password": "string (required)"
  }
  ```
- **Response 200**:
  ```json
  {
    "token": "string (Sanctum personal access token)",
    "user": {
      "id": "number",
      "name": "string",
      "email": "string"
    }
  }
  ```
- **Errors**: 401 invalid credentials, 403 email not verified
- **Note**: Single token per user — previous tokens are revoked on login.

---

### 5. Forgot Password
- **POST** `/password/forgot` (Throttled: 5 per minute)
- **Body**:
  ```json
  {
    "email": "string (required)"
  }
  ```
- **Response 200**:
  ```json
  {
    "message": "If that email exists, a password reset code has been sent."
  }
  ```
- **Note**: Returns generic message to avoid user enumeration.

---

### 6. Reset Password
- **POST** `/password/reset` (Throttled: 10 per minute)
- **Body**:
  ```json
  {
    "email": "string (required)",
    "code": "string (required, 4-6 digits)",
    "password": "string (required, min 8)",
    "password_confirmation": "string (required, must match password)"
  }
  ```
- **Response 200**:
  ```json
  {
    "message": "Password reset successful."
  }
  ```
- **Errors**: 422 invalid/expired code or validation errors
- **Side Effect**: Revokes all existing API tokens (logs out all devices).

---

## User Profile Endpoints
All profile endpoints require authentication: `Authorization: Bearer <token>`

### 7. Get User Profile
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

### 8. Set Basic Info
- **POST** `/profile/basic-info` (Protected)
- **Body** (all optional):
  ```json
  {
    "name": "string",
    "university_name": "string",
    "faculty": "string",
    "study_level": "string"
  }
  ```
- **Response 200**:
  ```json
  {
    "message": "Basic info updated successfully.",
    "user": {
      "id": "number",
      "name": "string",
      "university_name": "string",
      "faculty": "string",
      "study_level": "string"
    }
  }
  ```

---

### 9. Set Email & Password
- **POST** `/profile/email-password` (Protected or Unauthenticated)
- **Body**:
  - If authenticated (optional fields):
    ```json
    {
      "email": "string (optional)",
      "password": "string (optional, min 8)"
    }
    ```
  - If unauthenticated (required fields):
    ```json
    {
      "email": "string (required)",
      "password": "string (required, min 8)"
    }
    ```
- **Response 200 (update)**:
  ```json
  {
    "message": "Email and password updated successfully.",
    "user": {
      "id": "number",
      "email": "string"
    }
  }
  ```
- **Response 201 (create)**:
  ```json
  {
    "message": "User created. Please verify your email.",
    "token": "string",
    "user": {
      "id": "number",
      "email": "string"
    }
  }
  ```

---

### 10. Set Phone & Language
- **POST** `/profile/phone-language` (Protected)
- **Body** (all optional):
  ```json
  {
    "phone": "string",
    "language": "string (e.g., en, ar, fr)"
  }
  ```
- **Response 200**:
  ```json
  {
    "message": "Phone and language updated successfully.",
    "user": {
      "id": "number",
      "phone": "string",
      "language": "string"
    }
  }
  ```

---

### 11. Set Learning Objectives
- **POST** `/profile/learning-objectives` (Protected)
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
- **Response 201**:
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

### 12. Get Learning Objectives
- **GET** `/profile/learning-objectives` (Protected)
- **Response 200**:
  ```json
  {
    "objectives": [
      "string",
      "string"
    ]
  }
  ```

---

## General Notes

### Authentication
- Use `Authorization: Bearer <token>` header for protected endpoints.
- Tokens are Sanctum personal access tokens.
- Default mail driver is "log" in development (tokens sent to logs).

### Error Handling
All errors return JSON with appropriate HTTP status codes:
- **400**: Bad request
- **401**: Unauthenticated
- **403**: Forbidden / Email not verified
- **404**: Not found
- **422**: Validation error (includes error details)
- **429**: Rate limited (throttled)
- **500**: Internal server error

### Rate Limiting
- Email verification: 6 per minute
- Resend verification: 5 per minute
- Forgot password: 5 per minute
- Reset password: 10 per minute

### Database (PostgreSQL)
- Uses migrations for schema management (not schemaless like MongoDB).
- Verify email with code (stored hashed in `password_reset_tokens` or cache).
- Learning objectives stored in separate `learning_objectives` table with foreign key to users.



5) Password reset (code-based)

---

## Endpoints

### 1. Register User
**POST** `/register`

**Request Body:**
```json
{
    "name": "string (required, max:255)",
    "email": "string (required, email, unique)",
    "password": "string (required, min:8)"
}
```

**Response:**
- `201`: `{"message": "Registered. Please check your email for verification code."}`
- `422`: `{"errors": {"field": ["validation message"]}}`

**Notes:**
- Sends verification code automatically via email
- User must verify email before login

---

### 2. Login
**POST** `/login`

**Request Body:**
```json
{
    "email": "string (required, email)",
    "password": "string (required)"
}
```

**Response:**
- `200`: `{"token": "string", "user": {"id": int, "name": "string", "email": "string"}}`
- `401`: `{"message": "Invalid credentials"}`
- `403`: `{"message": "Email not verified."}`
- `422`: `{"errors": {"field": ["validation message"]}}`

**Notes:**
- Requires verified email
- Revokes all existing tokens (single token policy)
- Returns Sanctum token for subsequent requests

---

### 3. Get Current User
**GET** `/user`

**Headers:**
```
Authorization: Bearer {token}
```

**Response:**
- `200`: User object with `id`, `name`, `email`, `email_verified_at`
- `401`: Unauthorized

---

### 4. Request Password Reset Code
**POST** `/password/forgot`

**Request Body:**
```json
{
    "email": "string (required, email)"
}
```

**Response:**
- `200`: `{"message": "If that email exists, a reset code has been sent."}`

**Notes:**
- Always returns success to prevent email enumeration
- Sends 6-digit code via email
- Code expires in 10 minutes (configurable via `PASSWORD_RESET_CODE_TTL`)
- Throttled: 5 requests per minute

---

### 5. Reset Password with Code
**POST** `/password/reset`

**Request Body:**
```json
{
    "email": "string (required, email)",
    "code": "string (required, 6 digits)",
    "password": "string (required, min:8)",
    "password_confirmation": "string (required, must match password)"
}
```

**Response:**
- `200`: `{"message": "Password reset successful."}`
- `422`: `{"message": "Invalid code or expired."}`

**Notes:**
- Revokes all existing tokens (logout everywhere)
- Throttled: 10 requests per minute

---

### 6. Resend Email Verification Code
**POST** `/email/resend`

**Request Body:**
```json
{
    "email": "string (required, email)"
}
```

**Response:**
- `200`: `{"message": "Verification code sent to your email."}`
- `404`: `{"message": "User not found."}`
- `422`: `{"errors": {"field": ["validation message"]}}`

**Notes:**
- Only works for unverified users
- Returns error if email already verified
- Throttled: 5 requests per minute

---

### 7. Verify Email with Code
**POST** `/email/verify`

**Request Body:**
```json
{
    "email": "string (required, email)",
    "code": "string (required, 6 digits)"
}
```

**Response:**
- `200`: `{"message": "Email verified successfully."}`
- `200`: `{"message": "Email already verified."}`
- `422`: `{"message": "Invalid code or expired."}`

**Notes:**
- Uses 6-digit verification code sent via email (4-digit in development)
- Code expires in 10 minutes (configurable via `EMAIL_VERIFICATION_CODE_TTL`)
- Throttled: 6 requests per minute
- **Development bypass**: Use code `1234` in local/development environment

---

## Error Responses

### Validation Errors (422)
```json
{
    "errors": {
        "field_name": ["validation message"]
    }
}
```

### Common Validation Rules
- `name`: required, string, max:255
- `email`: required, email, max:255, unique (for registration)
- `password`: required, string, min:8
- `password_confirmation`: required, must match password
- `code`: required, digits:6

---

## Authentication Flow

1. **Register** → User receives verification code via email
2. **Verify Email** → Submit code via `/email/verify` endpoint
3. **Login** → Receive token
4. **Use Token** → Include in `Authorization: Bearer {token}` header
5. **Password Reset** → Request code → Reset with code → All tokens revoked

---

## Security Features

- **Single Token Policy**: Only one active token per user
- **Email Verification**: Required before login
- **Password Reset**: 6-digit codes with 10-minute expiry
- **Throttling**: Rate limiting on sensitive endpoints
- **Token Revocation**: All tokens revoked on password reset
- **Email Enumeration Protection**: Password reset always returns success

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

- `EMAIL_VERIFICATION_CODE_TTL`: Email verification code expiry in minutes (default: 10)
- `PASSWORD_RESET_CODE_TTL`: Password reset code expiry in minutes (default: 10)
- `MAIL_*`: Email configuration for notifications
- `CACHE_DRIVER`: Set to `redis` for Redis caching
- `REDIS_HOST`: Redis server host (default: redis)
- `REDIS_PORT`: Redis server port (default: 6379)
