# Foundation Follow-up Tasks

_Last updated: 2025-11-08_

- Populate `.env.example` with placeholders for storage disks, BaridiMob credentials, Google services, and DRM secrets.
- Configure CI pipeline (GitHub Actions) to run Pint, PHPStan, and PHPUnit inside the Docker environment.
- Add helper scripts or a `Makefile` covering common actions (migrate, seed, queue workers, horizon, test).
- Define logging/monitoring destinations (e.g., ELK/Sentry) and update `config/logging.php` accordingly.
- Finalise ER diagram exports (draw.io/DBML) for catalog and commerce domains.
- Align `docs/openapi.yaml` with new module offer endpoints and schema changes (semester column, offer pivot).
- Automate Postman collection export (auth + catalog) via `php artisan` command or CI artifact.
