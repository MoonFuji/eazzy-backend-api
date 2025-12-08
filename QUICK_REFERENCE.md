# Quick Reference Guide

Common commands and operations for deployment and maintenance.

## GitHub Actions & Deployment

### Trigger Deployment
```bash
# Push to main branch to trigger deployment
git commit -m "Deploy: update feature X"
git push origin main

# Check GitHub Actions progress
# https://github.com/YOUR_USERNAME/eazzy_backend/actions
```

### View Deployment Logs
```bash
# In GitHub Actions UI: Actions → Deploy Backend → Latest Run → Logs

# Common log locations:
# - Build logs: "Build, Test, and Push Docker Images" job
# - Test logs: "Run Laravel unit tests" step
# - Deploy logs: "Deploy to VPS" job
# - Health check logs: "Health check" step
```

### Manual Rollback
```bash
# If automated rollback fails, SSH into VPS:
ssh root@eazzyedu.xyz
cd /root/eazzy_backend

# Stop all containers
docker-compose down

# Start with previous images
docker-compose up -d

# Verify status
docker-compose ps
docker-compose logs -f
```

---

## VPS Management

### SSH Access
```bash
ssh root@eazzyedu.xyz
# or
ssh root@YOUR_VPS_IP
```

### Container Management
```bash
cd /root/eazzy_backend

# View running containers
docker-compose ps

# View logs (all services)
docker-compose logs -f

# View specific service logs
docker-compose logs -f app
docker-compose logs -f queue
docker-compose logs -f db
docker-compose logs -f redis
docker-compose logs -f traefik

# Stop all containers
docker-compose stop

# Start all containers
docker-compose start

# Restart all containers
docker-compose restart

# Restart specific container
docker-compose restart app

# Stop and remove all containers (keeps volumes)
docker-compose down

# Force pull latest images and start
docker-compose pull && docker-compose up -d

# Remove everything including volumes (WARNING: data loss!)
docker-compose down -v
```

### Database Operations
```bash
cd /root/eazzy_backend

# Access PostgreSQL
docker-compose exec db psql -U postgres -d eazzy_backend

# Run migrations
docker-compose exec app php artisan migrate

# Seed database
docker-compose exec app php artisan db:seed

# Backup database
docker-compose exec -T db pg_dump -U postgres eazzy_backend > backup_$(date +%Y%m%d_%H%M%S).sql

# Restore database (WARNING: overwrites current data)
docker-compose exec -T db psql -U postgres eazzy_backend < backup_YYYYMMDD_HHMMSS.sql

# Check database connection
docker-compose exec db psql -U postgres -d eazzy_backend -c "SELECT version();"
```

### File System & Storage
```bash
cd /root/eazzy_backend

# View Docker volumes
docker volume ls

# Check disk usage
df -h

# Check Docker system usage
docker system df

# Clean up unused Docker resources
docker system prune -a

# View MinIO buckets
docker-compose exec minio mc ls lesson-minio/

# Upload file to MinIO
docker-compose exec minio mc cp /path/to/file lesson-minio/lesson-assets/
```

### Application Commands
```bash
cd /root/eazzy_backend

# Run artisan command
docker-compose exec app php artisan tinker

# Check application status
docker-compose exec app php artisan status

# View job queue
docker-compose exec app php artisan queue:work --dry-run

# Dispatch test job
docker-compose exec app php artisan tinker
# Inside tinker: dispatch(new \App\Jobs\TestJob());

# Clear caches
docker-compose exec app php artisan cache:clear
docker-compose exec app php artisan route:clear
docker-compose exec app php artisan view:clear
```

---

## Monitoring & Health Checks

### Manual Health Check
```bash
# Check if site is accessible
curl -v https://eazzyedu.xyz

# Check SSL certificate
openssl s_client -connect eazzyedu.xyz:443

# Check API endpoint
curl https://eazzyedu.xyz/api/health

# Check specific service
curl -v https://eazzyedu.xyz/lessons
```

### Check Service Status
```bash
cd /root/eazzy_backend

# All containers
docker-compose ps

# Specific container
docker-compose ps app

# Container resource usage
docker stats

# View specific container logs with timestamps
docker-compose logs --timestamps app
```

### Certificate Management
```bash
cd /root/eazzy_backend

# View certificate expiration
docker-compose exec traefik cat /letsencrypt/acme.json | jq '.Certificates[] | .Certificate.Subject'

# Force certificate renewal (usually automatic)
docker-compose exec traefik traefik --acme.email=admin@eazzyedu.xyz --acme.storage=/letsencrypt/acme.json
```

---

## Debugging

### View Environment Variables
```bash
cd /root/eazzy_backend

# All env vars in app container
docker-compose exec app env | sort

# Specific var
docker-compose exec app php artisan config:get app.env
```

### Test Database Connection
```bash
docker-compose exec app php artisan tinker
# Inside tinker:
>>> DB::connection()->getPdo();
>>> DB::table('users')->count();
>>> exit;
```

### Test Cache (Redis)
```bash
docker-compose exec app php artisan tinker
# Inside tinker:
>>> cache()->put('test_key', 'test_value', 60);
>>> cache()->get('test_key');
>>> exit;
```

### Test Queue
```bash
docker-compose exec app php artisan tinker
# Inside tinker:
>>> dispatch(new \App\Jobs\SomeJob());
>>> DB::table('jobs')->count();
>>> exit;
```

### Execute PHP Code
```bash
docker-compose exec app php artisan tinker

# Inside tinker shell, you can run any Laravel code:
>>> \App\Models\User::count()
>>> \App\Models\User::first()
>>> auth()->user()->email
>>> exit;
```

---

## Performance & Optimization

### View Real-Time Stats
```bash
# Monitor resource usage
docker stats

# Kill resource-heavy container (after identifying in docker stats)
docker-compose kill app
docker-compose up -d app
```

### Database Optimization
```bash
cd /root/eazzy_backend

# Analyze and optimize tables
docker-compose exec db psql -U postgres -d eazzy_backend -c "ANALYZE;"

# View table sizes
docker-compose exec db psql -U postgres -d eazzy_backend -c "
SELECT 
  schemaname,
  tablename,
  pg_size_pretty(pg_total_relation_size(schemaname||'.'||tablename)) AS size
FROM pg_tables
WHERE schemaname NOT IN ('pg_catalog', 'information_schema')
ORDER BY pg_total_relation_size(schemaname||'.'||tablename) DESC;"
```

### Clear Redis Cache
```bash
docker-compose exec redis redis-cli FLUSHALL
```

### Check Queue Backlog
```bash
docker-compose exec app php artisan queue:work --dry-run
docker-compose exec redis redis-cli LLEN queues:default
```

---

## Troubleshooting

### Container Won't Start
```bash
# Check logs
docker-compose logs app

# Try rebuilding
docker-compose build --no-cache

# Check resources
docker system df

# Clean up and retry
docker system prune -a --volumes
docker-compose up -d
```

### High Disk Usage
```bash
# Check what's using space
du -sh /var/lib/docker/containers/*
du -sh /var/lib/docker/volumes/*

# Clean up logs
docker system prune -a

# Rotate logs
find /var/lib/docker/containers -name "*.log" -delete
```

### Slow Performance
```bash
# Check resource usage
docker stats

# Check database indexes
docker-compose exec db psql -U postgres -d eazzy_backend -c "\d+ table_name"

# Check slow queries (enable in PostgreSQL config)
docker-compose exec app php artisan tinker
>>> DB::enableQueryLog();
>>> \App\Models\User::all();
>>> dd(DB::getQueryLog());
```

### SSL Certificate Issues
```bash
# View certificate info
echo | openssl s_client -servername eazzyedu.xyz -connect eazzyedu.xyz:443 2>/dev/null | openssl x509 -noout -dates

# Check Traefik logs
docker-compose logs traefik

# Force renewal
docker-compose down traefik
docker-compose up -d traefik
```

---

## Backup & Recovery

### Backup Everything
```bash
cd /root/eazzy_backend

# Backup database
docker-compose exec -T db pg_dump -U postgres eazzy_backend | gzip > db_backup_$(date +%Y%m%d_%H%M%S).sql.gz

# Backup .env
cp .env .env.backup_$(date +%Y%m%d_%H%M%S)

# Backup MinIO data (if needed)
docker-compose exec minio mc mirror lesson-minio/lesson-assets ./lesson_assets_backup/

# Backup Docker volumes
tar czf volumes_backup_$(date +%Y%m%d_%H%M%S).tar.gz -C /var/lib/docker/volumes .

# Download backups to local machine
scp -r root@eazzyedu.xyz:/root/eazzy_backend/*.sql.gz ./backups/
scp -r root@eazzyedu.xyz:/root/eazzy_backend/.env.backup_* ./backups/
```

### Restore from Backup
```bash
# Stop services
docker-compose down

# Restore database
cat backup_YYYYMMDD_HHMMSS.sql | docker-compose exec -T db psql -U postgres eazzy_backend

# Restore .env
cp .env.backup_YYYYMMDD_HHMMSS .env

# Restart services
docker-compose up -d

# Verify
docker-compose logs -f
```

---

## Common Issues & Solutions

| Issue | Solution |
|-------|----------|
| "Connection refused" on port 8002 | Check if app container is running: `docker-compose ps app` |
| SSL certificate not renewing | Check Traefik logs: `docker-compose logs traefik` |
| Database migrations fail | Run manually: `docker-compose exec app php artisan migrate` |
| Queue jobs not processing | Check queue container: `docker-compose logs queue` |
| High memory usage | Restart app: `docker-compose restart app` |
| Images won't pull from GHCR | Re-login: `docker login ghcr.io` |
| "No space left on device" | Clean up: `docker system prune -a --volumes` |

---

## Useful Resources

- [Docker Compose Documentation](https://docs.docker.com/compose/)
- [Traefik Documentation](https://doc.traefik.io/)
- [PostgreSQL Documentation](https://www.postgresql.org/docs/)
- [Laravel Documentation](https://laravel.com/docs/)
- [GitHub Actions Documentation](https://docs.github.com/en/actions)

---

**Last Updated**: December 8, 2025
