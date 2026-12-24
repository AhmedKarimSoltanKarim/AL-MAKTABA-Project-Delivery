# AL-MAKTABA — Master Unified Project Blueprint

Every change to models, migrations, controllers, middleware, requests or views MUST be checked against this blueprint. Zero drift.

## 1. Directory structure & code ownership

Full file/route/flow breakdown: `docs/STUDY_GUIDE.md`.

**Module A — Identity, Access & Catalogue Management (Team Member 1)**
Stories: ST-01, ST-02, ST-04, ST-05, ST-08, ST-10 (authentication, RBAC middleware, member profile, inventory CRUD, user administration, executive metrics)
- Controllers: `Auth/AuthController`, `Librarian/InventoryController`, `Admin/AdminController`, `Public/LocaleController`, `Public/MemberPortalController` (`profile`, `updateProfile` only)
- Middleware: `EnsureUserHasRole`, `SetLocale`, `RedirectIfAuthenticated`
- Models/enums: `User`, `Category`, `Author`, `Book`, `RoleType`
- Requests/rules: `LoginRequest`, `RegisterRequest`, `ProfileRequest`, `UserRequest`, `BookRequest`, `AuthorRequest`, `CategoryRequest`, `SafeEmailAddress`
- Database: `users`, `password_reset_tokens`, `categories`, `authors`, `books` (+ `add_cover_url`) migrations; `UserFactory`, `CategoryFactory`, `AuthorFactory`, `BookFactory`; `DatabaseSeeder` users + `seedCatalog()`; `database/data/catalog.php`
- Views: `layouts/app`, `partials/navbar`, `partials/flash`, `public/auth/`, `member/profile`, `librarian/inventory/`, `admin/`
- Tests: TC-01, TC-02, TC-07

**Module B — Circulation Engine & Discovery (Team Member 2)**
Stories: ST-03, ST-06, ST-07, ST-09 (catalog search, physical checkouts/returns, automated fines, reservations)
- Controllers: `Librarian/TransactionController`, `Public/CatalogController`, `Public/MemberPortalController` (`dashboard`, `loans`, `fines`, `reservations`, `reserve`, `cancelReservation`)
- Services: `CirculationService`, `FineCalculatorService`; `Console/Commands/SweepCirculation` + scheduler
- Models/enums: `BorrowRecord`, `Reservation`, `Fine`, `BorrowStatus`, `ReservationStatus`, `FineStatus`
- Requests/exceptions: `CheckoutRequest`, `CirculationException`
- Database: `borrow_records`, `reservations`, `fines` migrations; `DatabaseSeeder::seedCirculation()`; `config/library.php`
- Views: `public/home`, `public/catalog/`, `member/{dashboard,loans,fines,reservations}`, `librarian/{desk,history}`, `partials/{stat-card,status-badge,book-cover}`
- Tests: TC-03, TC-04, TC-05, TC-06 (+ `tests/Concerns/InteractsWithCirculation.php`)

**Shared infrastructure** (edit after notifying the other owner)
- `routes/web.php`, `app/Http/Kernel.php`, `app/Providers/`, `database/seeders/DatabaseSeeder.php`, `resources/views/layouts/app.blade.php`, `lang/`, `app/Models/User.php` (B relies on `activeLoans`, `outstandingFineTotal`)

## 2. Database schema & relational integrity

- PostgreSQL 15, UUID primary keys, enforced foreign key constraints.
- Delete policy (approved):
  - `ON DELETE CASCADE` on dependent transactional mappings: `reservations.user_id`, `reservations.book_id`, `fines.borrow_record_id`.
  - `ON DELETE RESTRICT` on circulation/audit history and catalog parents: `borrow_records.user_id|book_id|issued_by|received_by`, `fines.settled_by`, `books.category_id|author_id`.
  - Users with history are deactivated (`is_active = false`), never hard-deleted — see `User::hasCirculationHistory()`.
- Core tables: `users` (`role_type` discriminator: `visitor`, `member`, `librarian`, `admin`), `categories`, `authors`, `books`, `borrow_records`, `reservations`, `fines`.
- `fines.borrow_record_id` is UNIQUE — enforces the 1:0..1 conditional fine rule.

## 3. Backend & architectural standards

- Strict MVC: controllers delegate state changes to Eloquent models and complex workflows to dedicated service classes:
  - `App\Services\CirculationService` — checkout, return, reservations, fine settlement, sweep.
  - `App\Services\FineCalculatorService` — the only place fine days/amounts are computed.
- Transactional & concurrency safety (NFR-06): all inventory modifications — checkout (UC-1), return (UC-2) — run inside `DB::transaction` with `lockForUpdate()` row locks; inventory can never go negative.
- Security:
  - Bcrypt hashing via `Hash::make`.
  - PDO parameter bindings via Eloquent/Query Builder only; never concatenate input into SQL.
  - CSRF verification on all state-changing forms.
  - Route guards: `auth`, `role:admin`, `role:librarian`, `role:member`.
  - Every `email` validation rule MUST be paired with `new App\Rules\SafeEmailAddress()` (CRLF-injection mitigation; `laravel/framework` 10.50.4 is the last 10.x and carries 5 unpatched advisories — see `composer audit`).
  - Do not enable the `token` auth guard or signed URLs on Laravel 10; production must run with `APP_DEBUG=false`.

## 4. Quality assurance & compliance

- PHPUnit with `RefreshDatabase` against a PostgreSQL test instance.
  - PostgreSQL: `composer test:pgsql` (uses `phpunit.pgsql.xml` + `.env.testing`, database `al_maktaba_test`).
  - Local server: Docker container `al-maktaba-pgsql` (postgres:15-alpine, `127.0.0.1:5432`, volume `al-maktaba-pgdata`). Start with `docker start al-maktaba-pgsql`.
  - Schema check: `php artisan migrate:fresh --env=testing --force`
  - Fast local run: `composer test` (in-memory SQLite; PostgreSQL-only assertions are skipped).
- Traceability — one class per test case in `tests/Feature/`, `#[Group('TC-0n')]`, `#[TestDox('TC-0n.x …')]`, methods prefixed `test_tc_0n_`; mandated names: `test_tc_03_out_of_stock_prevention`, `test_tc_04_fine_calculation_accuracy`:
  - TC-01 `Tc01AuthenticationTest` — authentication & registration
  - TC-02 `Tc02RoleAccessControlTest` — RBAC guards & portal access
  - TC-03 `Tc03OutOfStockPreventionTest` — out-of-stock prevention / non-negative inventory
  - TC-04 `Tc04FineComputationTest` — fine computation
  - TC-05 `Tc05CheckoutTest` — checkout UC-1 & reservations
  - TC-06 `Tc06ReturnTest` — return UC-2 & overdue sweep
  - TC-07 `Tc07DataIntegrityAndAdministrationTest` — relational integrity, inventory CRUD, user admin
- Run a single case: `php artisan test --group=TC-03`

## 5. Output mandate

- No conversational filler, pleasantries or boilerplate. Output only terminal commands or production-ready PSR-12 code.
- PSR-12 check: `./vendor/bin/pint --test --preset psr12 app database routes tests`

## 6. Localisation, theming & docs

- Every user-facing string goes through `__('English text')` and MUST have an entry in `lang/ar.json`; TC-02.13 fails otherwise. Framework messages live in `lang/{en,ar}/*.php`.
- Arabic renders RTL via `bootstrap.rtl.min.css`; use logical utilities (`ms-*`, `me-*`, `text-start`) and `dir="ltr"` on Latin-only inputs.
- Use theme-aware Bootstrap utilities (`bg-body`, `text-body-secondary`, …); never hard-code `bg-white` / `text-dark`.
- Seed books live in `database/data/catalog.php` (real, verified ISBNs). Project documentation lives in `docs/`.
