# Eazzy Backend API

A Laravel API backend with authentication, email verification, and password reset functionality.

## Features

- **Authentication**: Registration, login, logout with Laravel Sanctum
- **Email Verification**: 6-digit codes (4-digit in development with bypass)
- **Password Reset**: Secure code-based password reset
- **Redis Caching**: Fast verification code storage
- **Docker**: Containerized development and production environments
- **Catalog Management**: Modules → lessons → resources with admin authoring tooling
- **Student Catalog**: Published module browsing, enrollments, recent progress, and offer discovery
- **Quiz System**: Admin quiz creation with questions/options, student attempts with automatic scoring
- **Offers & Seeding**: Semester/annual bundles generated per level with strong seed data for testing
- **API Documentation**: Complete API documentation for Flutter integration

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
- **App**: Laravel API on port 8002
- **Database**: PostgreSQL on port 5432
- **Redis**: Redis cache on port 6379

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

## Security Features

- **Single Token Policy**: Only one active token per user
- **Email Verification**: Required before login
- **Password Reset**: 6-digit codes with 10-minute expiry
- **Rate Limiting**: Throttling on sensitive endpoints
- **Token Revocation**: All tokens revoked on password reset
- **Email Enumeration Protection**: Password reset always returns success

## License

MIT License
