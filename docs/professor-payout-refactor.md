# Professor Payout System Revamp

_Last updated: 2025-11-07_

## 1. Context
- Current backend records student payments and enrollments but does **not** translate revenue into professor compensation.
- New business rules introduce difficulty-based coefficients, 500-student revenue thresholds, and a 15% revenue share for instructors.
- We remain in development; migrations can be rebuilt from scratch without data retention concerns.

## 2. Objectives
1. Model difficulty tiers and coefficients independent of learning catalog categories.
2. Detect every 500 paid subscriptions and allocate 15% of the corresponding revenue to professors.
3. Provide auditable payout cycles, including adjustments (bonuses, coefficient changes).
4. Surface visibility for admins (management dashboards) and professors (earnings history).

## 3. Proposed Architecture
### 3.1 Domain Additions
- `payout_categories`: canonical list of difficulty tiers with coefficient values and descriptions.
- `module_payout_profiles`: assigns modules to payout categories per academic period (semester/year) and links responsible professors.
- `subscription_milestones`: snapshots cumulative paid student counts; created whenever total paid subscriptions crosses a multiple of 500.
- `payout_cycles`: represents each 500-subscription batch, stores captured revenue and share percentage.
- `payout_allocations`: per-professor breakdown (points, coefficient, calculated amount, bonus, final total).
- `payout_adjustments`: optional manual overrides or bonuses attached to an allocation.

### 3.2 Services & Jobs
- `SubscriptionMilestoneService`: listens to successful payments (or runs nightly job) to insert milestones and trigger payout cycles.
- `PayoutCycleService`: computes unit value (`(milestone_revenue * share_percent) / total_points`) and persists allocations.
- `PayoutDisbursementJob`: queues finance export (CSV/email) and notifications to professors.
- Admin controllers for managing categories, configuring module assignments, and reviewing payout cycles; professor-facing endpoints for viewing earnings.

### 3.3 Configuration Strategy
- Store revenue share percentage (default 15%), threshold size (500), and academic calendar metadata in a `payout_settings` table to allow runtime updates.
- Maintain history of coefficients by effective date to support recalculation if rules change mid-year.

## 4. Database Migration Plan
Because we are in a rebuild-friendly environment:

1. **Reset groundwork**
   - `php artisan migrate:fresh --seed` after completing new migrations.
   - Remove obsolete tables (`module_categories`, `module_chapters`, related pivots) already deprecated in the module refactor.
2. **New migrations**
   - Create tables listed in §3.1 with appropriate foreign keys (`modules`, `users`, `payments`).
   - Update `modules` to include `current_payout_category_id` (nullable FK) for quick lookup.
   - Add event hooks to `payments` (model observer) to emit milestone checks.
3. **Seed data**
   - Seed default payout categories (Catégorie 1/2/3 with coefficients 2 / 1.5 / 1).
   - Preload academic periods (e.g., 2025-2026 Semestre 1 & 2) with module assignments matching the provided distribution (4-1-4 and 4-2-3).

## 5. Implementation Steps
1. **Schema & Models**
   - Write migrations, Eloquent models, and factories for new payout tables.
   - Update existing models (`Module`, `Lesson`, `Payment`) to expose new relationships.
2. **Milestone Detection**
   - Implement domain service that aggregates `payments` or `student_packages` to compute total paid subscriptions.
   - Create queued job to ensure milestone creation is idempotent (500, 1000, …).
3. **Cycle Computation**
   - Implement `PayoutCycleService` to:
     - Sum coefficients per semester using `module_payout_profiles`.
     - Calculate unit value and allocations.
     - Persist rows in `payout_cycles` and `payout_allocations` within a DB transaction.
4. **Admin Interfaces**
   - Build CRUD endpoints for payout categories, module assignments, and adjustments.
   - Add API to trigger recalculation for a milestone if coefficients change.
5. **Professor Visibility**
   - Add endpoints to list allocations (`/professor/payouts`) and display totals per cycle.
6. **Notifications & Export**
   - Generate CSV report per cycle; optionally integrate with finance email channel.
   - Notify professors when a cycle closes and payment is scheduled.
7. **Testing**
   - Feature tests for milestone creation, payout calculation, and bonus adjustments.
   - Contract tests for new APIs (update Postman/OpenAPI).
   - Seeded demo data to run manual QA (simulate 1000+ subscriptions).

## 6. Operational Considerations
- **Idempotency**: Guard against duplicate cycles if multiple workers process the same milestone.
- **Adjustments**: When coefficients or share percentages change, record effective dates and recalc only future cycles.
- **Audit Trail**: Log every allocation and adjustment with responsible admin ID.
- **Error Handling**: Failed cycle calculations should alert via logging/monitoring (Telescope, Sentry).

## 7. Rollback Strategy
- In dev, rerun `migrate:fresh --seed` if schema or seed data needs to be rebuilt.
- Maintain migration order to allow future production upgrades (keep irreversible data-loss steps clearly documented even if tolerated in dev).

## 8. Dependencies & Sequencing
- Finalise modules/lessons testing (current milestone) before introducing payout refactor into active branches.
- Update `docs/domain-model.md` and `docs/openapi.yaml` after migrations to stay aligned.
- Coordinate with frontend/mobile teams to consume professor payout endpoints once stabilized.

## 9. Open Questions
- Source of truth for academic calendar (separate service vs. static config?).
- Handling of partial refunds or payment disputes (affects subscription counts).
- Bonus policy workflow (manual approval vs. rule-based).

---
Use this document as the canonical reference while implementing the payout revamp. Update as decisions evolve or new requirements surface.
