# Pre-Deployment Checklist

Complete this checklist before deploying to production.

## 🚀 Local Development

- [ ] All unit tests pass locally: `./vendor/bin/phpunit tests/Unit`
- [ ] All feature tests pass locally: `./vendor/bin/phpunit tests/Feature`
- [ ] Code follows project standards: `./vendor/bin/pint`
- [ ] Code is properly linted: `./vendor/bin/phpstan analyse`
- [ ] No sensitive data in `.env.example`
- [ ] `.gitignore` includes `.env`
- [ ] `.gitignore` includes `vendor/`
- [ ] Docker builds successfully: `docker-compose build`
- [ ] Services start without errors: `docker-compose up -d`
- [ ] Application is accessible: `curl http://localhost:8002`
- [ ] All services are healthy: `docker-compose ps`

## 🐙 GitHub Repository

- [ ] Repository is set to private (if needed)
- [ ] GitHub Actions is enabled
- [ ] `.github/workflows/deploy.yml` is present and correct
- [ ] No sensitive credentials in repository
- [ ] `DEPLOYMENT.md` and `VPS_SETUP.md` are in repository
- [ ] Correct branch name in workflow (`main`)

## 🔐 GitHub Secrets

- [ ] Secret `VPS_HOST` is set to your VPS domain/IP
- [ ] Secret `VPS_SSH_KEY` contains the full private SSH key (with BEGIN/END lines)
- [ ] `GITHUB_TOKEN` is available (automatically created by GitHub)
- [ ] No other secrets are required (or are documented and added)

## 🖥️ VPS Preparation

- [ ] VPS is running and accessible via SSH
- [ ] SSH key is authorized on VPS (`~/.ssh/authorized_keys`)
- [ ] Docker is installed and running: `docker --version`
- [ ] Docker Compose is installed: `docker-compose --version`
- [ ] Firewall allows ports 22, 80, 443
- [ ] Domain DNS is pointing to VPS IP (test with: `nslookup eazzyedu.xyz`)
- [ ] `/root/eazzy_backend` directory exists
- [ ] `.env` file is created on VPS with production values
- [ ] All database credentials are secure and unique
- [ ] MinIO credentials are set to strong passwords
- [ ] Docker Hub/GHCR login is configured (if using private images)

## 📋 Application Configuration

- [ ] `docker-compose.yml` is correct for production
- [ ] `traefik.yml` is configured with correct domain
- [ ] Email in Traefik config (`admin@eazzyedu.xyz`) is valid
- [ ] All environment variables are documented
- [ ] Application KEY is generated and stored in .env
- [ ] Database migrations are up-to-date
- [ ] Laravel is configured for HTTPS in production
- [ ] `APP_DEBUG=false` in production .env
- [ ] `APP_ENV=production` in production .env

## 🐳 Docker Images

- [ ] Dockerfile builds successfully: `docker build -t test .`
- [ ] Both `app` and `queue` images are built correctly
- [ ] Images are pushed to GHCR (test with first deployment)
- [ ] Image tags follow versioning strategy
- [ ] `.dockerignore` excludes unnecessary files

## 🏥 Health Checks

- [ ] Application healthcheck endpoint is defined (`/health`)
- [ ] Database healthcheck is configured
- [ ] Redis healthcheck is configured
- [ ] MinIO healthcheck is configured
- [ ] Traefik can access the app on port 8002

## 📊 Monitoring & Logging

- [ ] Docker logs are accessible: `docker-compose logs`
- [ ] Log rotation is configured (optional)
- [ ] Backup strategy is planned
- [ ] Database backup script is ready (optional)
- [ ] Monitoring/alerting is configured (optional)

## 🔄 Rollback Procedure

- [ ] Previous Docker images are retained for quick rollback
- [ ] Rollback procedure is documented and tested
- [ ] Database backup exists before first deployment
- [ ] Team knows how to manually rollback if needed

## ✅ Testing Before Production

- [ ] First deployment is to a staging environment (if available)
- [ ] Deployment workflow completes successfully
- [ ] All containers start without errors
- [ ] Health checks pass
- [ ] Application is accessible at `https://eazzyedu.xyz`
- [ ] HTTPS certificate is valid (no warnings in browser)
- [ ] Database connection works
- [ ] File uploads work (MinIO)
- [ ] Queue jobs process correctly
- [ ] Caching works with Redis

## 🚨 Post-Deployment

- [ ] GitHub Actions logs show successful deployment
- [ ] VPS logs show no errors: `docker-compose logs`
- [ ] All services are running: `docker-compose ps`
- [ ] Website is accessible and responsive
- [ ] SSL certificate is valid: `curl -v https://eazzyedu.xyz`
- [ ] Database is accessible and contains expected data
- [ ] Backups are automated and working
- [ ] Monitoring is active and alerting works
- [ ] Team is notified of successful deployment

## 📞 Post-Deployment Communication

- [ ] Notify team of successful deployment
- [ ] Share deployment details (timestamp, version, deployed by)
- [ ] Provide rollback contact person in case of issues
- [ ] Document any manual configuration changes made

## 🔍 Regular Maintenance

- [ ] Set up regular database backups (daily recommended)
- [ ] Set up disk space monitoring
- [ ] Set up SSL certificate renewal monitoring
- [ ] Set up automatic security updates (optional)
- [ ] Plan for regular health checks (weekly)
- [ ] Document deployment procedures for team
- [ ] Schedule regular security audits
- [ ] Monitor Docker image sizes and cleanup old images

---

## Notes

Add any project-specific notes or additional requirements here:

- [ ] Custom requirement 1
- [ ] Custom requirement 2
- [ ] Custom requirement 3

---

## Approval Sign-Off

Before deploying to production, ensure the following people have reviewed and approved:

| Role | Name | Approval | Date |
|------|------|----------|------|
| Lead Developer | _____________ | ☐ | _____________ |
| DevOps/Infrastructure | _____________ | ☐ | _____________ |
| Project Manager | _____________ | ☐ | _____________ |

---

**Last Updated**: December 8, 2025

**Deployment Ready**: ☐ Yes ☐ No

**Issues/Blockers**: 
_________________________________________________________________________________________________

