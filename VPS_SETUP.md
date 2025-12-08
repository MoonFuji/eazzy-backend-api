# VPS Initial Setup Guide

This guide walks through the one-time setup required on your VPS before the first deployment.

## Prerequisites

- VPS running Ubuntu 20.04 or later
- Root or sudo access
- Domain name (eazzyedu.xyz) pointed to VPS IP
- GitHub account with deployed SSH key

---

## Step 1: SSH Access and Basic Setup

```bash
# SSH into VPS as root
ssh root@YOUR_VPS_IP

# Update system packages
apt update && apt upgrade -y

# Install essential tools
apt install -y curl wget git htop vim
```

---

## Step 2: Install Docker and Docker Compose

```bash
# Install Docker using official script
curl -fsSL https://get.docker.com -o get-docker.sh
sudo sh get-docker.sh
rm get-docker.sh

# Add user to docker group (optional, for non-root use)
# usermod -aG docker your_username

# Verify Docker installation
docker --version
docker run hello-world

# Install Docker Compose
sudo curl -L "https://github.com/docker/compose/releases/latest/download/docker-compose-$(uname -s)-$(uname -m)" -o /usr/local/bin/docker-compose
sudo chmod +x /usr/local/bin/docker-compose

# Verify Docker Compose installation
docker-compose --version
```

---

## Step 3: Create Deployment Directory and User

```bash
# Create deployment directory
mkdir -p /root/eazzy_backend
cd /root/eazzy_backend

# Create deployment user (optional but recommended)
# useradd -m -s /bin/bash deployer
# mkdir -p /home/deployer/.ssh
# chmod 700 /home/deployer/.ssh
```

---

## Step 4: Configure Docker Authentication for GHCR

If using **private** GitHub Container Registry:

```bash
# Create Docker config directory
mkdir -p ~/.docker

# Login to GitHub Container Registry
docker login ghcr.io

# When prompted:
# Username: YOUR_GITHUB_USERNAME
# Password: YOUR_GITHUB_PERSONAL_ACCESS_TOKEN (PAT with read:packages scope)

# Verify login
docker pull ghcr.io/YOUR_USERNAME/eazzy_backend/app:latest
```

If using **public** images, this step is not required.

---

## Step 5: Configure SSH Key for GitHub Actions

The SSH key is used by GitHub Actions to connect to your VPS. It should already be on your VPS:

```bash
# Verify SSH key is present and has correct permissions
ls -la ~/.ssh/

# The public key should be in ~/.ssh/authorized_keys
cat ~/.ssh/authorized_keys

# If needed, add your GitHub Actions SSH key:
echo "YOUR_PUBLIC_KEY_CONTENT" >> ~/.ssh/authorized_keys
chmod 600 ~/.ssh/authorized_keys
chmod 700 ~/.ssh
```

---

## Step 6: Create Production .env File

```bash
cd /root/eazzy_backend

# Create .env file with production values
cat > .env << 'EOF'
APP_NAME=Eazzy
APP_ENV=production
APP_KEY=base64:GENERATE_THIS_WITH_php_artisan_key_generate
APP_DEBUG=false
APP_URL=https://eazzyedu.xyz

# Database Configuration
DB_CONNECTION=pgsql
DB_HOST=db
DB_PORT=5432
DB_DATABASE=eazzy_backend
DB_USERNAME=postgres
DB_PASSWORD=CHANGE_THIS_TO_STRONG_PASSWORD

# Cache
CACHE_DRIVER=redis
REDIS_HOST=redis
REDIS_PORT=6379

# Storage (MinIO S3)
MINIO_ENDPOINT=http://minio:9000
MINIO_ROOT_USER=minioadmin
MINIO_ROOT_PASSWORD=CHANGE_THIS_TO_STRONG_PASSWORD
MINIO_ACCESS_KEY=minioadmin
MINIO_SECRET_KEY=CHANGE_THIS_TO_STRONG_PASSWORD
LESSON_ASSET_BUCKET=lesson-assets

# Lesson Configuration
LESSON_MANIFEST_URL_TTL=5

# Add any other application-specific variables here
EOF

# Set correct permissions
chmod 600 .env

# Verify the file
cat .env
```

**⚠️ Important Security Notes:**
- Change all `CHANGE_THIS_TO_STRONG_PASSWORD` values to secure random passwords
- Generate a proper APP_KEY using: `openssl rand -base64 32`
- Never commit this .env file to Git
- Keep backups of this file in a secure location

---

## Step 7: Create Docker Compose and Traefik Config Files

These will be synced from GitHub Actions, but create initial versions:

```bash
cd /root/eazzy_backend

# Create empty placeholder files (will be overwritten by GitHub Actions)
touch docker-compose.yml
touch traefik.yml

# Set correct permissions
chmod 644 docker-compose.yml traefik.yml
```

---

## Step 8: Create Volumes and Directories

```bash
cd /root/eazzy_backend

# Docker will create volumes automatically, but you can pre-create them:
docker volume create eazzy_backend_db_data
docker volume create eazzy_backend_redis_data
docker volume create eazzy_backend_minio_data
docker volume create eazzy_backend_traefik_letsencrypt

# Set proper permissions for Let's Encrypt volume
docker volume inspect eazzy_backend_traefik_letsencrypt
```

---

## Step 9: Configure Firewall (UFW)

```bash
# Enable UFW firewall
ufw enable

# Allow SSH (critical!)
ufw allow 22/tcp

# Allow HTTP and HTTPS
ufw allow 80/tcp
ufw allow 443/tcp

# Verify rules
ufw status

# Optional: Allow specific IPs for additional security
# ufw allow from YOUR_IP to any port 22
```

---

## Step 10: Test Manual Deployment (Before GitHub Actions)

```bash
cd /root/eazzy_backend

# Pull images (may need to login first for private registry)
docker pull ghcr.io/YOUR_USERNAME/eazzy_backend/app:latest
docker pull ghcr.io/YOUR_USERNAME/eazzy_backend/queue:latest

# Start services
docker-compose up -d

# Check status
docker-compose ps

# View logs
docker-compose logs -f

# Health check
curl -k https://eazzyedu.xyz

# Stop services (if testing)
docker-compose down
```

---

## Step 11: Set Up Log Rotation

Create a logrotate configuration to prevent log files from consuming all disk space:

```bash
sudo cat > /etc/logrotate.d/docker-containers << 'EOF'
/var/lib/docker/containers/*/*.log {
  rotate 7
  daily
  compress
  delaycompress
  missingok
  copytruncate
}
EOF

# Test logrotate
sudo logrotate -f /etc/logrotate.d/docker-containers
```

---

## Step 12: Enable Automatic System Updates (Optional)

```bash
# Install unattended-upgrades
apt install -y unattended-upgrades

# Configure automatic security updates
dpkg-reconfigure -plow unattended-upgrades

# Verify configuration
cat /etc/apt/apt.conf.d/50unattended-upgrades
```

---

## Step 13: Add Monitoring and Backup

### Monitor Disk Space
```bash
# Add cron job to monitor disk usage
cat > /usr/local/bin/check_disk.sh << 'EOF'
#!/bin/bash
THRESHOLD=80
USAGE=$(df / | tail -1 | awk '{print $5}' | sed 's/%//')
if [ $USAGE -gt $THRESHOLD ]; then
  echo "WARNING: Disk usage is at ${USAGE}%"
  # Send alert (email, slack, etc.)
fi
EOF

chmod +x /usr/local/bin/check_disk.sh

# Add to crontab
crontab -e
# Add: 0 * * * * /usr/local/bin/check_disk.sh
```

### Backup Database Periodically
```bash
cat > /usr/local/bin/backup_db.sh << 'EOF'
#!/bin/bash
BACKUP_DIR=/root/eazzy_backend/backups
mkdir -p $BACKUP_DIR
TIMESTAMP=$(date +%Y%m%d_%H%M%S)

cd /root/eazzy_backend
docker-compose exec -T db pg_dump -U postgres eazzy_backend | gzip > $BACKUP_DIR/db_backup_${TIMESTAMP}.sql.gz

# Keep only last 7 backups
find $BACKUP_DIR -name "db_backup_*.sql.gz" -type f -mtime +7 -delete

echo "Database backup completed: $BACKUP_DIR/db_backup_${TIMESTAMP}.sql.gz"
EOF

chmod +x /usr/local/bin/backup_db.sh

# Add to crontab for daily backups at 2 AM
# 0 2 * * * /usr/local/bin/backup_db.sh
```

---

## Step 14: Verify Let's Encrypt Setup

After first deployment:

```bash
# Check certificate status
docker-compose exec traefik ls -la /letsencrypt/

# View certificate details
docker-compose exec traefik cat /letsencrypt/acme.json | grep -o '"main":"[^"]*' | cut -d'"' -f4
```

---

## Troubleshooting

### Docker Not Starting
```bash
# Check Docker status
systemctl status docker

# Start Docker service
systemctl start docker

# Enable auto-start
systemctl enable docker
```

### Insufficient Disk Space
```bash
# Check disk usage
df -h

# Clean up Docker unused images/volumes
docker system prune -a --volumes
```

### Certificate Issues
```bash
# Check Traefik logs
docker-compose logs traefik

# Manually renew certificate
docker-compose exec traefik traefik --acme.storage=/letsencrypt/acme.json
```

### Can't Pull from GHCR
```bash
# Verify Docker login
cat ~/.docker/config.json

# Re-login to GHCR
docker login ghcr.io
docker pull ghcr.io/YOUR_USERNAME/eazzy_backend/app:latest
```

---

## Next Steps

1. Follow this guide to set up your VPS
2. Add GitHub Actions secrets (VPS_HOST, VPS_SSH_KEY) to your GitHub repository
3. Push to main branch to trigger first deployment
4. Monitor GitHub Actions logs and VPS for any issues
5. Set up monitoring and backups as needed

---

## Support Commands

```bash
# SSH into VPS
ssh root@eazzyedu.xyz

# View running containers
docker-compose ps

# View all logs
docker-compose logs -f

# View specific service logs
docker-compose logs -f app
docker-compose logs -f queue

# Stop all containers
docker-compose down

# Restart all containers
docker-compose restart

# Stop specific container
docker-compose stop app

# Force rebuild (pull fresh images)
docker-compose pull && docker-compose up -d

# Remove and recreate database (WARNING: data loss!)
docker-compose down -v && docker-compose up -d

# Check database connection
docker-compose exec db psql -U postgres -d eazzy_backend -c "SELECT 1"

# View storage usage
docker system df
```
