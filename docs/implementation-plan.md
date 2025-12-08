# Eazzy Backend Implementation Plan

_Last updated: 2025-11-24_

## 1. Objectives & Guiding Principles
- Deliver a production-grade Laravel backend powering the Eazzy mobile app.
- Prioritise student learning flows (catalog → purchase → content → Q&A) with secure media access.
- Ensure compliance with Algerian data residency (Law 18-07) and BaridiMob payment integration.
- Maintain modular, testable code with CI automation and observability from day one.

## 2. High-Level Roadmap
1. **Foundation Readiness (Week 1-2)**
   - Finalise requirements, tech stack, project governance.
   - Create ER diagram, DBML, and OpenAPI scaffolding.
   - Set up dev environments (Docker, `.env.example`, CI skeleton).
2. **Core Domain Build (Week 3-6)**
   - Auth enhancements, user roles, profiles, device management.
   - Content catalog (modules → lessons → lesson_resources) with admin CRUD. ✅ Initial CRUD + tests complete (currently undergoing QA).
   - Student catalog read APIs surfacing published modules/lessons. ✅
   - Offers, enrollments, progress tracking. _Module ↔ offer linking seeded; checkout & enrollment orchestration pending._
3. **Engagement & Interaction (Week 7-8)**
   - Quizzes engine plus course notifications (Q&A and live sessions removed from scope).
   - Email/SMS hooks and in-app announcements.
4. **Payments & Payouts (Week 9)**
   - BaridiMob integration, payment reconciliation, professor payout engine (see `docs/professor-payout-refactor.md`).
5. **Hardening & Launch Prep (Week 10-12)**
   - Security pass (DRM enforcement, rate limiting, device guard).
   - Load/performance testing, monitoring, deployment automation.
   - UAT with students/professors, production rollout.

## 3. Workstreams & Deliverables

### 3.1 Project Setup & Tooling
- ✅ Repo initialised (Laravel 11) with Sail/Docker composer.
- [ ] Define `.env.example` with payment, storage, live session placeholders.
- [ ] Configure CI (GitHub Actions) for lint, tests, static analysis (PHPStan, Pint, PHPUnit/Pest).
- [ ] Add `Makefile`/scripts for common workflows (migrate, seed, queue, horizon).
- [ ] Logging & monitoring strategy (Stackdriver/ELK + Sentry/Flare).

### 3.2 Database & Domain Model
- [ ] Finalise ER diagram (Mermaid + draw.io + DBML) in `docs/`.
- [ ] Sequence migrations:
  1. Users & profiles (roles, devices, activity logs).
   2. Catalog: modules, lessons, lesson_resources, professor assignments.
  3. Learning: quizzes, attempts, answers, progress, downloads.
   4. Commerce: offers, offer_items (module scope), payments, student_packages, enrollments, payout_cycles & allocations.
  5. Interaction: QA threads/messages, live sessions, registrations.
- [x] Seeders for baseline data (sample catalog + admin/professor/student accounts).
- [ ] Model factories & test fixtures.

### 3.3 Authentication & Authorization
- [ ] Enhance `users` model with roles, state tracking, Sanctum token guard.
- [ ] Device registration (limit per student, enforcement middleware).
- [ ] Email/phone verification flow, password reset, login history.
- [ ] Policies & gates for admin/professor/student access patterns.
- [ ] Audit trail using `activity_logs` + `spatie/laravel-activitylog` or custom.

- [x] API resources (`ModuleResource`, `LessonResource`, etc.) with pagination & filtering.
- [x] Admin CRUD controllers for modules/lessons/resources (with validation/soft deletes).
- [x] Student-facing catalog endpoints (list/detail only returning published content).
- [x] Media storage service: admin video upload endpoint + queue-driven FFmpeg pipeline targeting MinIO (`lesson_assets` disk), manifest rewriting, encrypted segments, and DRM hooks now live.
- [ ] Caching strategy (taggable cache for catalog, invalidation on updates).

- [x] Offer ↔ module linking for semester/annual bundles seeded and exposed via catalog endpoints.
- [ ] Offer CRUD UI/API and purchase → enrollment orchestration.
- [ ] Initial catalog uses fixed-price SKUs (990/790/490/6000/8000 DZD); design admin edit screens for future flexibility.
- [ ] Persist explicit acceptance of purchase terms alongside each payment for compliance.
- [ ] Enrollment service unlocking modules based on offer scope & payment status.
- [ ] Student dashboard endpoints for active offers, expiry dates, learning state.
- [ ] Lesson progress tracking + offline download permissions (downloads indefinite until policy update).
- [ ] Background jobs for expiry checks, reminders.

### 3.6 Quizzes & Assessments
- [ ] Detailed execution steps captured in [Quiz Implementation Plan](./quiz-implementation-plan.md).
- [ ] Quiz builder (admin) with question types (MCQ single/multi, true/false, short text).
- [ ] Module progress roll-up driven by lesson quiz completion while keeping lessons freely accessible.
- [ ] Student quiz APIs: start attempt, submit, auto-score, review results.
- [ ] Analytics endpoints (scores, average, completion) for professors/admin.
- [ ] Data retention policies and attempt limits.

### 3.7 Notifications & Engagement
- [ ] Push/email notifications (Laravel Notifications, FCM/email provider).
- [ ] In-app announcements for new lessons/modules.
- [ ] Optional reminders for quiz availability and expiring access.

### 3.9 Payments & Payouts
- [ ] BaridiMob client (REST) with webhook handler.
- [ ] Payment orders creation, callback verification, idempotency safeguards.
- [ ] Enrollment unlock triggered on `succeeded` status; transactions treated as final (no refund flow initially).
- [ ] Payout engine per `professor-payout-refactor.md` (milestone detection, cycles, allocations, adjustments).
- [ ] Admin/finance dashboards + exports for payouts; professor earnings endpoints.
- [ ] Financial reconciliation jobs & alerts.

### 3.10 Security & Compliance
- [ ] Harden rate limits (login, content, downloads) + enforce single concurrent device policy.
- [ ] DRM features (watermarking, tokenised download, device checks).
- [ ] Data residency: ensure storage on Algerian VPS (videos), backups policy, MinIO/S3 encryption at rest.
- [ ] Privacy compliance: anonymisation scripts, consent logging, data access requests.
- [ ] Penetration testing checklist.

### 3.11 Observability & Operations
- [ ] Centralised logging (structured logs, correlation IDs).
- [ ] Metrics/health checks (Prometheus/Grafana or Laravel Telescope -> limited in prod).
- [ ] Alerting on queue failures, payment errors, high download volumes; rotate activity logs after ~30 days.
- [ ] Deployment pipeline: staging/prod, database migrations, rollback strategy.
- [ ] Disaster recovery plan (backups, RPO/RTO).

## 4. Documentation & Collaboration
- Maintain `docs/` folder with ER diagrams, API spec, onboarding guide.
- Create story/task breakdown in issue tracker (GitHub Projects/Jira) aligning with roadmap.
- Weekly status update covering milestone progress, blockers, risks.

## 5. Testing Strategy
- Unit & feature tests for all services/controllers.
- Contract tests for mobile API (OpenAPI + Postman collection).
- Performance tests (k6) for high-traffic endpoints (catalog, media download).
- Security tests: automated (Laravel security checks) + manual review (OWASP ASVS).
- UAT script for student and professor journeys before launch.

## 6. Risk Register (Initial)
| Risk | Impact | Mitigation |
| --- | --- | --- |
| Video file leakage | High | Signed URLs, watermarking, DRM tokens, device cap |
| Payment provider downtime | Medium | Retry/backoff, manual fallbacks, clear messaging |
| Scaling under exam spikes | High | Horizontal scaling plan, caching, load tests |
| Compliance breach (data residency) | High | VPS storage checks, audit logs |
| Knowledge silos | Medium | Documentation, code reviews, pairing |

## 7. Definition of Done per Feature
- Migrations + models + factories.
- Controllers/services with validation and policies.
- Tests (unit + feature) passing in CI.
- API documented (OpenAPI + Postman sync).
- Monitoring metrics configured (if applicable).
- Demo walkthrough recorded or written for stakeholders.

## 8. Next Immediate Actions
1. Validate offer purchase flow requirements (payment, enrollment unlock) and scope remaining implementation.
2. Refresh ER diagram/DBML + OpenAPI with new semester/offer schema (draft updates committed, full pass still required).
3. Socialise `professor-payout-refactor.md` with stakeholders; confirm coefficients, thresholds, and semester mapping.
4. Draft migrations for payout tables alongside remaining commerce scaffolding.
5. Configure CI pipeline jobs (Pint, PHPStan, PHPUnit) to guard new workstreams.
