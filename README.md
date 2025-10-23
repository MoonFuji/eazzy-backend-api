# Eazzy Backend API

A Laravel API backend with authentication, email verification, and password reset functionality.

## Features

- **Authentication**: Registration, login, logout with Laravel Sanctum
- **Email Verification**: 6-digit codes (4-digit in development with bypass)
- **Password Reset**: Secure code-based password reset
- **Redis Caching**: Fast verification code storage
- **Docker**: Containerized development and production environments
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

### Authentication
- `POST /api/register` - User registration
- `POST /api/login` - User login
- `GET /api/user` - Get current user (protected)

### Email Verification
- `POST /api/email/verify` - Verify email with code
- `POST /api/email/resend` - Resend verification code

### Password Reset
- `POST /api/password/forgot` - Request reset code
- `POST /api/password/reset` - Reset password with code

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

## Security Features

- **Single Token Policy**: Only one active token per user
- **Email Verification**: Required before login
- **Password Reset**: 6-digit codes with 10-minute expiry
- **Rate Limiting**: Throttling on sensitive endpoints
- **Token Revocation**: All tokens revoked on password reset
- **Email Enumeration Protection**: Password reset always returns success

## License

MIT License