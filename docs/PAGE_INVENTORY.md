# AL-MAKTABA — System Page Inventory

Source of truth: `php artisan route:list --json -v` and `resources/views/` (Laravel 10.50.4).
All application routes run inside the `web` middleware group (session, CSRF verification, `SubstituteBindings`).

## 1. Totals

| Metric | Count |
|---|---:|
| Registered routes (all) | **47** |
| Application routes (`routes/web.php`) | **42** |
| — Page routes (`GET`, render a view) | **17** |
| — Action routes (`POST` / `PUT` / `PATCH` / `DELETE`, redirect back) | **21** |
| — Utility routes (language switcher) | 1 |
| — Legacy URL redirects (301) | 3 |
| Framework / vendor routes (not application pages) | 5 |
| Blade view files | **26** |
| — Page views (1:1 with page routes) | **17** |
| — Layout | 1 |
| — Shared partials | 5 |
| — Page-scoped partials | 3 |

Every page is available in English and Arabic (RTL) and in light or dark theme — see [BILINGUAL_SETUP.md](BILINGUAL_SETUP.md).

Guard legend:

| Label | Middleware stack |
|---|---|
| Public | `web` only |
| Guest | `guest` (`RedirectIfAuthenticated` → role home) |
| Auth | `auth` |
| Member | `auth`, `role:member` |
| Staff | `auth`, `role:librarian,admin` |
| Admin | `auth`, `role:admin` |

Story legend: ST-01 Authentication · ST-02 RBAC · ST-03 Catalog search · ST-04 Member profile · ST-05 Inventory CRUD · ST-06 Checkout/Return · ST-07 Fines · ST-08 User administration · ST-09 Reservations · ST-10 Executive metrics.

## 2. Page matrix (17 pages)

Ownership per [TEAM_CONTRIBUTION.md](TEAM_CONTRIBUTION.md) — full breakdown in [STUDY_GUIDE.md](STUDY_GUIDE.md). Page numbers are stable IDs (referenced in §6), not display order.

### Module A — Identity, Access & Catalogue Management (8 pages)

| # | Page title | Route | Name | Controller@method | View | Guard | Story / TC | Purpose & workflow |
|---|---|---|---|---|---|---|---|---|
| 4 | Sign in | `GET /login` | `login` | `App\Http\Controllers\Auth\AuthController@showLogin` | `public/auth/login` | Guest | ST-01 · TC-01 | Login form (CSRF, remember-me). |
| 5 | Become a member | `GET /register` | `register` | `App\Http\Controllers\Auth\AuthController@showRegister` | `public/auth/register` | Guest | ST-01 · TC-01 | Self-registration form; account is created as `member` with a generated membership number. |
| 6a | My profile | `GET /member/profile` | `member.profile` | `App\Http\Controllers\Public\MemberPortalController@profile` | `member/profile` | Member | ST-04 · TC-02 | Membership card (number, email, member since, loan count) and a form to update name, phone, address and password (current password required). |
| 12 | Inventory · Books | `GET /librarian/inventory/books` | `librarian.inventory.books` | `App\Http\Controllers\Librarian\InventoryController@books` | `librarian/inventory/books` | Staff | ST-05 · TC-07 | Book CRUD via Add/Edit modals; available/total copies; delete blocked for books with history. |
| 13 | Inventory · Authors | `GET /librarian/inventory/authors` | `librarian.inventory.authors` | `App\Http\Controllers\Librarian\InventoryController@authors` | `librarian/inventory/authors` | Staff | ST-05 · TC-07 | Author CRUD via modals; book count; delete disabled when books exist. |
| 14 | Inventory · Categories | `GET /librarian/inventory/categories` | `librarian.inventory.categories` | `App\Http\Controllers\Librarian\InventoryController@categories` | `librarian/inventory/categories` | Staff | ST-05 · TC-07 | Category CRUD via modals; auto slug; delete disabled when books exist. |
| 15 | Administration | `GET /admin` | `admin.dashboard` | `App\Http\Controllers\Admin\AdminController@dashboard` | `admin/dashboard` | Admin | ST-10 · TC-02 | Executive metrics: titles/copies, active and overdue loans, pending reservations, users by role, fines outstanding vs. collected, recent circulation. |
| 16 | Users & Roles | `GET /admin/users` | `admin.users` | `App\Http\Controllers\Admin\AdminController@users` | `admin/users` | Admin | ST-08 · TC-07 | User DataTable; Add/Edit modals (role, active flag, password reset); delete becomes deactivate when history exists. |

### Module B — Circulation Engine & Discovery (9 pages)

| # | Page title | Route | Name | Controller@method | View | Guard | Story / TC | Purpose & workflow |
|---|---|---|---|---|---|---|---|---|
| 1 | Welcome | `GET /` | `home` | `App\Http\Controllers\Public\CatalogController@home` | `public/home` | Public | ST-03 · TC-02 | Landing page: hero search, title/copy/author counters, category shortcuts, 8 most recent books. |
| 2 | Catalog | `GET /catalog` | `catalog.index` | `App\Http\Controllers\Public\CatalogController@index` | `public/catalog/index` | Public | ST-03 · TC-02 | Keyword search (title, ISBN, publisher, author; `ILIKE` on PostgreSQL), filters (category, author, available-only), sort (title, newest, year), 12 per page. |
| 3 | *Book title* | `GET /catalog/{book}` | `catalog.show` | `App\Http\Controllers\Public\CatalogController@show` | `public/catalog/show` | Public | ST-03, ST-09 · TC-02, TC-05 | Book detail: metadata, live availability, queue length, related titles; members get Reserve / Cancel reservation; guests get Sign-in prompt. |
| 6 | My Library | `GET /member` | `member.dashboard` | `App\Http\Controllers\Public\MemberPortalController@dashboard` | `member/dashboard` | Member | ST-04 · TC-02 | Member home: membership number, active loans vs. limit, overdue count, reservation queue, outstanding fines. |
| 7 | Loan history | `GET /member/loans` | `member.loans` | `App\Http\Controllers\Public\MemberPortalController@loans` | `member/loans` | Member | ST-04 · TC-02 | DataTable of all loans: borrowed/due/returned dates, status, linked fine. |
| 8 | Fines | `GET /member/fines` | `member.fines` | `App\Http\Controllers\Public\MemberPortalController@fines` | `member/fines` | Member | ST-04, ST-07 · TC-04 | DataTable of fines with outstanding balance and borrowing-block warning. |
| 9 | Reservations | `GET /member/reservations` | `member.reservations` | `App\Http\Controllers\Public\MemberPortalController@reservations` | `member/reservations` | Member | ST-09 · TC-05 | DataTable of reservations (pending/fulfilled/cancelled/expired) with pickup deadline and Cancel action. |
| 10 | Circulation Desk | `GET /librarian` | `librarian.dashboard` | `App\Http\Controllers\Librarian\TransactionController@desk` | `librarian/desk` | Staff | ST-06, ST-07 · TC-03–TC-06 | Desk KPIs; tabs for active loans (Return modal with fine preview), unpaid fines (Paid / Waive), reservation queue (Issue → prefilled Checkout modal). |
| 11 | Circulation history | `GET /librarian/history` | `librarian.history` | `App\Http\Controllers\Librarian\TransactionController@history` | `librarian/history` | Staff | ST-06, ST-07 · TC-06 | Audit DataTable of the latest 1,000 loans: issuing/receiving staff, status, fine. |

## 3. Action routes (21, no view — redirect back with flash message)

| Route | Name | Controller@method | Guard | Story / TC | Module | Workflow |
|---|---|---|---|---|---|---|
| `PUT /member/profile` | `member.profile.update` | `App\Http\Controllers\Public\MemberPortalController@updateProfile` | Member | ST-04 · TC-02 | A | Updates name/phone/address; optional password change validated with `current_password`. Email and role cannot be changed here. |
| `POST /login` | `login.attempt` | `App\Http\Controllers\Auth\AuthController@login` | Guest + `throttle:10,1` | ST-01 · TC-01 | A | Validates credentials (active accounts only), 5-attempt lockout, session regeneration, role-based redirect. |
| `POST /register` | `register.store` | `App\Http\Controllers\Auth\AuthController@register` | Guest + `throttle:5,1` | ST-01 · TC-01 | A | `Hash::make` password, forces `role_type = member`, issues membership number, logs in. |
| `POST /logout` | `logout` | `App\Http\Controllers\Auth\AuthController@logout` | Auth | ST-01 · TC-01 | A | Logout, session invalidation, CSRF token regeneration. |
| `POST /member/reservations/{book}` | `member.reserve` | `App\Http\Controllers\Public\MemberPortalController@reserve` | Member | ST-09 · TC-05 | B | `CirculationService::reserve` (row-locked). |
| `DELETE /member/reservations/{reservation}` | `member.reservations.cancel` | `App\Http\Controllers\Public\MemberPortalController@cancelReservation` | Member + ownership check | ST-09 · TC-05 | B | Cancels own pending reservation. |
| `POST /librarian/checkout` | `librarian.checkout` | `App\Http\Controllers\Librarian\TransactionController@checkout` | Staff | ST-06 · TC-03, TC-05 | B | UC-1: `CirculationService::checkout` in `DB::transaction` + `lockForUpdate()`. |
| `POST /librarian/loans/{borrowRecord}/return` | `librarian.return` | `App\Http\Controllers\Librarian\TransactionController@return` | Staff | ST-06, ST-07 · TC-04, TC-06 | B | UC-2: `CirculationService::returnBook`; fine via `FineCalculatorService`. |
| `PATCH /librarian/fines/{fine}` | `librarian.fines.settle` | `App\Http\Controllers\Librarian\TransactionController@settleFine` | Staff | ST-07 · TC-04 | B | Marks fine `paid` or `waived` once, records settling staff. |
| `POST /librarian/inventory/books` | `librarian.inventory.books.store` | `App\Http\Controllers\Librarian\InventoryController@storeBook` | Staff | ST-05 · TC-07 | A | Create book; `available_copies = total_copies`. |
| `PUT /librarian/inventory/books/{book}` | `librarian.inventory.books.update` | `App\Http\Controllers\Librarian\InventoryController@updateBook` | Staff | ST-05 · TC-07 | A | Row-locked update; recomputes availability; total cannot drop below copies on loan. |
| `DELETE /librarian/inventory/books/{book}` | `librarian.inventory.books.destroy` | `App\Http\Controllers\Librarian\InventoryController@destroyBook` | Staff | ST-05 · TC-07 | A | Delete only without circulation history. |
| `POST /librarian/inventory/authors` | `librarian.inventory.authors.store` | `App\Http\Controllers\Librarian\InventoryController@storeAuthor` | Staff | ST-05 · TC-07 | A | Create author. |
| `PUT /librarian/inventory/authors/{author}` | `librarian.inventory.authors.update` | `App\Http\Controllers\Librarian\InventoryController@updateAuthor` | Staff | ST-05 · TC-07 | A | Update author. |
| `DELETE /librarian/inventory/authors/{author}` | `librarian.inventory.authors.destroy` | `App\Http\Controllers\Librarian\InventoryController@destroyAuthor` | Staff | ST-05 · TC-07 | A | Delete only without books. |
| `POST /librarian/inventory/categories` | `librarian.inventory.categories.store` | `App\Http\Controllers\Librarian\InventoryController@storeCategory` | Staff | ST-05 · TC-07 | A | Create category (slug auto-generated). |
| `PUT /librarian/inventory/categories/{category}` | `librarian.inventory.categories.update` | `App\Http\Controllers\Librarian\InventoryController@updateCategory` | Staff | ST-05 · TC-07 | A | Update category. |
| `DELETE /librarian/inventory/categories/{category}` | `librarian.inventory.categories.destroy` | `App\Http\Controllers\Librarian\InventoryController@destroyCategory` | Staff | ST-05 · TC-07 | A | Delete only without books. |
| `POST /admin/users` | `admin.users.store` | `App\Http\Controllers\Admin\AdminController@storeUser` | Admin | ST-08 · TC-07 | A | Create user with any role. |
| `PUT /admin/users/{user}` | `admin.users.update` | `App\Http\Controllers\Admin\AdminController@updateUser` | Admin | ST-08 · TC-07 | A | Change role, active flag, optional password; self-demotion blocked. |
| `DELETE /admin/users/{user}` | `admin.users.destroy` | `App\Http\Controllers\Admin\AdminController@destroyUser` | Admin | ST-08 · TC-07 | A | Hard delete, or deactivate when `User::hasCirculationHistory()`; self-delete blocked. |

## 3a. Utility and legacy routes

| Route | Target | Guard | Module | Note |
|---|---|---|---|---|
| `GET /locale/{locale}` (`locale.switch`) | `App\Http\Controllers\Public\LocaleController` | Public | A | Stores `en` / `ar` in the session and redirects back; unknown locales → 404. |
| `ANY /admin/dashboard` | 301 → `/admin` | Public (target is guarded) | A | Legacy alias. |
| `ANY /librarian/desk` | 301 → `/librarian` | Public (target is guarded) | B | Legacy alias. |
| `ANY /librarian/inventory` | 301 → `/librarian/inventory/books` | Public (target is guarded) | A | Legacy alias. |

## 4. Framework / vendor routes (not application pages)

| Route | Source | Guard | Note |
|---|---|---|---|
| `GET /api/user` | `routes/api.php` (Laravel scaffold closure) | `auth:sanctum` | Unused by the application. |
| `GET /sanctum/csrf-cookie` | `Laravel\Sanctum\Http\Controllers\CsrfCookieController@show` | Public | SPA CSRF helper; unused by Blade views. |
| `GET /_ignition/health-check` | Spatie Ignition | `RunnableSolutionsEnabled` | Dev only (`APP_DEBUG=true`). |
| `POST /_ignition/execute-solution` | Spatie Ignition | `RunnableSolutionsEnabled` | Dev only. |
| `POST /_ignition/update-config` | Spatie Ignition | `RunnableSolutionsEnabled` | Dev only. |

## 5. Non-page views (9)

| View | Type | Used by |
|---|---|---|
| `layouts/app` | Master layout | All 17 pages — Bootstrap 5.3.3 (LTR or RTL build), Bootstrap Icons, jQuery 3.7.1, DataTables 1.13.8 (+ Arabic i18n), theme bootstrap script, modal/confirm helpers |
| `partials/navbar` | Shared partial | Layout — role-aware navigation, language switcher, dark-mode toggle |
| `partials/book-cover` | Shared partial | Cover image with icon fallback — catalog cards, book detail |
| `partials/flash` | Shared partial | Layout — session flash + validation errors |
| `partials/stat-card` | Shared partial | `public/home`, `member/dashboard`, `librarian/desk`, `admin/dashboard` |
| `partials/status-badge` | Shared partial | Loan / reservation / fine status badges |
| `public/catalog/_card` | Page partial | `public/home`, `public/catalog/index`, `public/catalog/show` |
| `librarian/inventory/_tabs` | Page partial | Books / Authors / Categories pages |
| `librarian/inventory/_book-fields` | Page partial | Add / Edit book modals |

## 6. Story coverage

| Story | Module | Pages | Action routes |
|---|---|---|---|
| ST-01 Authentication | A | 4, 5 | `login.attempt`, `register.store`, `logout` |
| ST-02 RBAC | A | all guarded pages (6–16) | all guarded actions |
| ST-03 Catalog search | B | 1, 2, 3 | — |
| ST-04 Member profile | A (6a) · B (6, 7, 8) | 6, 6a, 7, 8 | `member.profile.update` |
| ST-05 Inventory CRUD | A | 12, 13, 14 | 9 inventory actions |
| ST-06 Checkout / Return | B | 10, 11 | `librarian.checkout`, `librarian.return` |
| ST-07 Fines | B | 8, 10, 11 | `librarian.fines.settle` |
| ST-08 User administration | A | 16 | `admin.users.store`, `.update`, `.destroy` |
| ST-09 Reservations | B | 3, 9 | `member.reserve`, `member.reservations.cancel` |
| ST-10 Executive metrics | A | 15 | — |

## 7. Gaps

| Gap | Story | Detail |
|---|---|---|
| No password-reset flow | ST-01 (Module A) | `password_reset_tokens` table exists, but there are no forgot/reset routes or views. |
| Unused scaffold routes | — | `GET /api/user` and `GET /sanctum/csrf-cookie` can be removed if no API/SPA is planned. |
