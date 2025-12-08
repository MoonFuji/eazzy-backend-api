# Eazzy Backend Deployment Guide

## Overview

This document describes the complete CI/CD deployment pipeline for the Eazzy Backend application using GitHub Actions, Docker, Traefik, and a VPS.

### Architecture

```
GitHub Push → GitHub Actions
  ├── Build Docker Images (app, queue)
  ├── Push to GHCR (GitHub Container Registry)
  ├── Run Laravel Unit Tests
  └── On Success:
       ├── Rsync config files to VPS
       ├── SSH: Pull images, restart containers
       ├── Health check
       └── Rollback on failure
```

---

## Prerequisites

### VPS Setup
- **OS**: Linux (Ubuntu 20.04+ recommended)
- **Software**: Docker, Docker Compose installed and running
- **Network**: SSH access from GitHub Actions, port 80/443 open for Traefik
- **DNS**: Domain (eazzyedu.xyz) pointed to VPS IP

### Local Development
- Docker and Docker Compose installed
- SSH key pair generated for VPS deployment
- GitHub repository with Actions enabled

---

## GitHub Actions Secrets Configuration

Add the following secrets to your GitHub repository (Settings → Secrets and variables → Actions):

| Secret Name | Description | Example |
|---|---|---|
| `VPS_HOST` | VPS IP or domain | `eazzyedu.xyz` or `192.168.1.100` |
| `VPS_SSH_KEY` | Private SSH key contents (full id_rsa file) | `-----BEGIN OPENSSH PRIVATE KEY-----...` |

**Optional Secrets** (if needed for additional notifications):
- `SLACK_WEBHOOK`: For Slack notifications on deploy success/failure

### How to Add Secrets

1. Go to your GitHub repository → Settings → Secrets and variables → Actions
2. Click "New repository secret"
3. Name: `VPS_HOST`, Value: Your VPS IP or domain
4. Click "New repository secret"
5. Name: `VPS_SSH_KEY`, Value: Paste entire contents of your id_rsa_eazzy file (including BEGIN/END lines)

---

## Environment Variables

### VPS .env File

Create `.env` file on VPS at `/root/eazzy_backend/.env` with production values:

```bash
APP_NAME=Eazzy
APP_ENV=production
APP_KEY=base64:YOUR_APP_KEY_HERE
APP_DEBUG=false
APP_URL=https://eazzyedu.xyz

DB_CONNECTION=pgsql
DB_HOST=db
DB_PORT=5432
DB_DATABASE=eazzy_backend
DB_USERNAME=postgres
DB_PASSWORD=your_secure_password_here

CACHE_DRIVER=redis
REDIS_HOST=redis
REDIS_PORT=6379

MINIO_ENDPOINT=http://minio:9000
MINIO_ROOT_USER=minioadmin
MINIO_ROOT_PASSWORD=your_secure_password_here
MINIO_ACCESS_KEY=minioadmin
MINIO_SECRET_KEY=your_secure_password_here
LESSON_ASSET_BUCKET=lesson-assets

LESSON_MANIFEST_URL_TTL=5
```

**Important**: Never commit production .env to GitHub. Use GitHub Actions to rsync it securely.

---

## Workflow Steps Explained

### 1. Build, Test, and Push Phase

**Job**: `build-test-push`

#### Build and Push Docker Images
- Checks out latest code from `main` branch
- Builds Docker images for `app` and `queue` services using your Dockerfile
- Pushes images to GitHub Container Registry (GHCR):
  - `ghcr.io/username/eazzy_backend/app:latest`
  - `ghcr.io/username/eazzy_backend/queue:latest`

**Images tagged**: Only with `latest` tag (can be extended with git SHA for versioning)

#### Run Laravel Unit Tests
- Installs PHP dependencies via Composer
- Generates application key
- Runs database migrations in testing environment
- Executes PHPUnit tests (Unit suite)
- **Deployment stops if tests fail**

### 2. Deploy Phase

**Job**: `deploy` (depends on `build-test-push` passing)

#### Step 1: Checkout Code
- Prepares SSH key for deployment

#### Step 2: Rsync Config Files
- Syncs only necessary files to VPS:
  - `docker-compose.yml` (service definitions)
  - `traefik.yml` (Traefik configuration)
  - `.env` (environment variables, production values)
- **Note**: Application source code is NOT synced; only config and images are used from GHCR

#### Step 3: Pull Images and Restart Containers
- SSH into VPS
- Navigates to `/root/eazzy_backend/`
- Runs `docker-compose pull` to fetch latest images from GHCR
- Runs `docker-compose up -d` to start/restart all services
- Waits 10 seconds for services to stabilize
- Displays running containers with `docker-compose ps`

**Services started**:
- `app` (Laravel Octane on port 8002, exposed via Traefik on 443)
- `queue` (Laravel queue worker)
- `db` (PostgreSQL)
- `redis` (Caching and queue storage)
- `minio` (S3-compatible storage)
- `traefik` (SSL/TLS reverse proxy, Let's Encrypt)

#### Step 4: Health Check
- Sends HTTPS GET request to `https://eazzyedu.xyz`
- Expects HTTP 200 response
- **If health check fails, triggers rollback**

#### Step 5: Rollback on Failure
- If any step in deploy job fails, rolls back to previous container state
- Stops all containers with `docker-compose down`
- Restarts with previous image tags (would require image tagging strategy)

---

## Traefik Configuration

### SSL/TLS with Let's Encrypt
- **Certificate Resolver**: Let's Encrypt (ACME)
- **Challenge Type**: TLS-ALPN
- **Cert Storage**: `/letsencrypt/acme.json` (persisted in Docker volume)
- **Renewal**: Automatic before expiration

### Routing
- **Domain**: `eazzyedu.xyz`
- **HTTP to HTTPS**: Automatically redirected (can be added if needed)
- **Backend**: Routes to `app` service on port 8002

### Traefik Dashboard
- Access at `http://localhost:8081/dashboard` (if exposed)
- Currently set to insecure mode for local testing; disable in production if not needed

---

## Docker Images

### Image Registry
All images are pushed to GitHub Container Registry (GHCR):

```
ghcr.io/YOUR_USERNAME/eazzy_backend/app:latest
ghcr.io/YOUR_USERNAME/eazzy_backend/queue:latest
```

### Image Pulls on VPS
The VPS must be able to pull images from GHCR. For private repositories:
- Configure Docker login in VPS or use GitHub Personal Access Token (PAT)
- Store credentials in `/root/.docker/config.json`

---

## Services and Dependencies

### Application (app)
- **Image**: `ghcr.io/YOUR_USERNAME/eazzy_backend/app:latest`
- **Port**: 8002 (internal), exposed via Traefik on 443
- **Entrypoint**: Laravel Octane (RoadRunner)
- **Dependencies**: db, redis, minio, queue
- **Health Check**: Every 30s, runs `php -v`

### Queue Worker
- **Image**: `ghcr.io/YOUR_USERNAME/eazzy_backend/queue:latest`
- **Command**: `php artisan queue:work --queue=media,default --sleep=3 --tries=3`
- **Dependencies**: db, redis, minio
- **Purpose**: Processes background jobs (media transcoding, etc.)

### Database (PostgreSQL)
- **Image**: `postgres:15-alpine`
- **Port**: 5432 (internal)
- **Volume**: `db_data` (persistent)
- **Health Check**: Every 10s, runs `pg_isready`

### Cache & Queue (Redis)
- **Image**: `redis:7-alpine`
- **Port**: 6379 (internal)
- **Volume**: `redis_data` (persistent)
- **Purpose**: Cache driver and queue storage

### Storage (MinIO)
- **Image**: `minio/minio:latest`
- **Ports**: 9000 (API), 9001 (console)
- **Volume**: `minio_data` (persistent)
- **Initialization**: `minio-setup` service creates lesson-assets bucket
- **Health Check**: Every 30s, checks `/minio/health/live`

### Reverse Proxy (Traefik)
- **Image**: `traefik:v2.10`
- **Ports**: 80 (HTTP), 443 (HTTPS)
- **Volume**: `traefik_letsencrypt` (stores SSL certificates)
- **Purpose**: SSL termination, routing, certificate management

---

## Networks and Volumes

### Networks
- **app-network**: Bridge network connecting all services

### Volumes
- **db_data**: PostgreSQL data persistence
- **redis_data**: Redis data persistence
- **minio_data**: MinIO object storage data
- **traefik_letsencrypt**: SSL certificate storage

---

## Deployment Flow Diagram

```
1. Developer pushes to main branch
   ↓
2. GitHub Actions triggered
   ├─ Build Docker images (app, queue)
   ├─ Push to GHCR
   ├─ Run Unit Tests (exit on failure)
   │
3. If tests pass:
   ├─ Rsync config files to VPS
   ├─ SSH into VPS
   ├─ Pull latest images from GHCR
   ├─ Run docker-compose up -d
   ├─ Health check HTTPS endpoint
   │
4. If health check fails:
   └─ Rollback to previous state
   
5. If everything succeeds:
   └─ ✅ Deployment complete
```

---

## Manual VPS Setup (First Time)

Before first deployment, prepare your VPS:

```bash
# SSH into VPS
ssh root@eazzyedu.xyz

# Create deployment directory
mkdir -p /root/eazzy_backend

# Install Docker (if not already installed)
curl -fsSL https://get.docker.com -o get-docker.sh
sudo sh get-docker.sh

# Install Docker Compose
sudo curl -L "https://github.com/docker/compose/releases/latest/download/docker-compose-$(uname -s)-$(uname -m)" -o /usr/local/bin/docker-compose
sudo chmod +x /usr/local/bin/docker-compose

# Configure Docker to pull from GHCR (if private)
docker login ghcr.io -u YOUR_USERNAME -p YOUR_GITHUB_TOKEN

# Create .env file with production values
nano /root/eazzy_backend/.env
```

---

## Monitoring and Troubleshooting

### View Logs
```bash
# SSH into VPS
ssh root@eazzyedu.xyz
cd /root/eazzy_backend

# View all service logs
docker-compose logs -f

# View specific service logs
docker-compose logs -f app
docker-compose logs -f queue
```

### Check Service Status
```bash
docker-compose ps
```

### Manual Rollback
```bash
# If automated rollback fails
docker-compose down
docker-compose up -d
```

### Certificate Status
```bash
# Check Let's Encrypt certificates
docker exec <traefik_container_id> ls -la /letsencrypt/
```

---

## Security Considerations

1. **SSH Key**: Store VPS_SSH_KEY securely in GitHub Secrets only; never commit to repo
2. **.env File**: Keep production .env out of version control; rsync securely
3. **Database Credentials**: Use strong passwords in .env
4. **MinIO Credentials**: Change default minioadmin credentials in production
5. **API Access**: Limit Traefik dashboard access in production
6. **Image Registry**: Use private GHCR if needed; configure Docker auth on VPS

---

## Future Enhancements

1. **Image Versioning**: Tag images with git SHA or version numbers for better rollback
2. **Slack Notifications**: Add Slack webhook notifications on deploy success/failure
3. **Feature Flags**: Implement blue-green deployments for zero-downtime updates
4. **Monitoring**: Integrate Prometheus/Grafana for metrics and alerting
5. **Backup Strategy**: Implement automated database backups
6. **Load Balancing**: Add multiple app instances with health-based routing

---

## Support

For issues or questions:
1. Check GitHub Actions logs for build/test failures
2. SSH into VPS and check `docker-compose logs`
3. Review this documentation for configuration details

