# AL-MAKTABA — Team Contribution Statement

| | |
|---|---|
| **Project** | AL-MAKTABA: Library Management System (Laravel 10, PostgreSQL) |
| **Team Member 1** | _Name_ · _Student ID_ · Module A: Inventory, Administration & Analytics |
| **Team Member 2** | _Name_ · _Student ID_ · Module B: Circulation & Discovery |
| **Distribution** | Documentation 50 / 50 · Practical implementation 50 / 50 |

This statement records the documentation and practical implementation work completed by each team member. Responsibility was divided by functional module, so that each member owns a complete vertical slice (database schema, business logic, interface and automated tests) and an equal share of the written report.

---

## 1. Summary matrix

| Area | Team Member 1 (Module A) | Team Member 2 (Module B) |
|---|---|---|
| **Documentation** | Requirements Analysis; Database Design & ERD | UML System Modelling; Testing & Validation |
| **Core business logic** | Inventory Management Engine; User Administration System; Executive Analytics Dashboard | Circulation Engine; Fine Calculation; Reservation Queue; Dynamic Catalogue Search |
| **Application architecture** | Application Foundation: request pipeline, role-based route protection, bilingual (Arabic/English, RTL) layout | Service layer: `CirculationService`, `FineCalculatorService`, scheduled maintenance command |
| **Database** | `users`, `categories`, `authors`, `books` (stock CHECK constraint, ISBN uniqueness); catalogue seed data; factories | `borrow_records`, `reservations`, `fines` (date-ordering CHECK, partial unique index, 1:0..1 fine constraint); circulation seeding |
| **Interface** | Inventory management screens, user administration, analytics dashboard, layout and navigation | Public catalogue and book detail, member loans/fines/reservations, librarian circulation desk and history |
| **Automated tests** | TC-01, TC-02, TC-07 (37 tests) | TC-03, TC-04, TC-05, TC-06 (32 tests) |
| **Share** | **50 %** | **50 %** |

---

## 2. Documentation phase

| Report chapter | Team Member 1 | Team Member 2 |
|---|:---:|:---:|
| Introduction, problem statement and objectives | Joint | Joint |
| Requirements Analysis: stakeholders, functional requirements (user stories ST-01 to ST-10), non-functional requirements | ● | |
| Database Design: Entity-Relationship Diagram, relational schema, integrity constraints, foreign-key delete policy | ● | |
| UML System Modelling: use-case, class, sequence and activity diagrams | | ● |
| Testing & Validation: test plan, test cases TC-01 to TC-07, results and traceability to requirements | | ● |
| Conclusion and future work | Joint | Joint |

---

## 3. Practical implementation phase

### 3.1 Team Member 1: Module A

| Component | Implementation scope | Principal files |
|---|---|---|
| **Inventory Management Engine** | CRUD for books, authors and categories (12 actions). Stock invariant `0 ≤ available ≤ total` enforced by validation, by a row-locked (`lockForUpdate`) recomputation inside a database transaction, and by a PostgreSQL CHECK constraint. Available copies are recalculated from copies on loan when total stock changes. ISBN-10/13 normalisation and uniqueness. Deletion blocked for records with dependent circulation or catalogue data. | `Librarian/InventoryController`, `BookRequest`, `AuthorRequest`, `CategoryRequest`, `Models/Book`, `Models/Author`, `Models/Category`, `librarian/inventory/*` |
| **User Administration System** | Account creation and maintenance across administrator, librarian and member roles; membership-number generation; account status management (activation and deactivation); deactivate-instead-of-delete for users with circulation history to preserve the audit trail; protection against self-demotion, self-deactivation and self-deletion. | `Admin/AdminController`, `UserRequest`, `Models/User`, `admin/users` |
| **Executive Analytics Dashboard** | Database-side aggregation across users, books, loans, reservations and fines: users per role, catalogue size and stock, active and overdue loans, pending reservations, unpaid and collected fines, recent activity. | `AdminController::dashboard`, `admin/dashboard`, `partials/stat-card` |
| **Application Foundation** | Layered request pipeline and middleware registration; role-based route protection (`EnsureUserHasRole`); session-based sign-in and registration; member profile; Arabic/English localisation with RTL layout; shared layout, navigation and notifications; catalogue seed data. | `Http/Kernel.php`, `Middleware/*`, `Auth/AuthController`, `Public/LocaleController`, `layouts/app`, `partials/*`, `lang/*`, `database/data/catalog.php` |

### 3.2 Team Member 2: Module B

| Component | Implementation scope | Principal files |
|---|---|---|
| **Circulation Engine** | Checkout and return as atomic, row-locked transactions with deadlock retry; borrower eligibility (role, status, loan limit, fine threshold); duplicate-loan prevention; conditional stock decrement and guarded increment; staff audit columns; overdue detection. | `Services/CirculationService`, `Librarian/TransactionController`, `CheckoutRequest`, `Models/BorrowRecord`, `librarian/desk`, `librarian/history` |
| **Fine Calculation** | Single-source fine computation (per started 24-hour period at the configured rate); automatic fine on late return; settlement as paid or waived with settling staff recorded; outstanding fines block further borrowing. | `Services/FineCalculatorService`, `Models/Fine`, `config/library.php`, `member/fines` |
| **Reservations** | First-come reservation queue per title; copies held for earlier reservers at checkout; pickup window passed to the next member on return, cancellation or lapse; owner-only cancellation; scheduled expiry. | `CirculationService::reserve`, `cancelReservation`, `expireReservations`, `Models/Reservation`, `member/reservations` |
| **Dynamic Catalogue Search** | Public catalogue with keyword substring search over title, ISBN, publisher and author name (trigram-indexed in PostgreSQL), category, author and availability filters, stable sorting and paginated results preserving the query string; book detail with reservation state. | `Public/CatalogController`, `Book::scopeSearch`, `public/catalog/*`, `public/home` |
| **Scheduled maintenance** | Hourly `library:sweep` command marking overdue loans, expiring stale reservations and promoting the next member in each queue; overlap lock, output log and failure logging. | `Console/Commands/SweepCirculation`, `Console/Kernel.php` |

---

## 4. Shared responsibilities

Both members contributed to and reviewed the following shared artefacts: `routes/web.php`, `database/seeders/DatabaseSeeder.php`, `lang/ar.json` (each member adds translations for their own interface text), and `Models/User.php` (loan and fine helpers used by Module B).

---

## 5. Declaration

We confirm that this statement accurately reflects the division of work on the AL-MAKTABA project, and that documentation and practical implementation were shared equally between the two team members.

| | Team Member 1 | Team Member 2 |
|---|---|---|
| Name | | |
| Signature | | |
| Date | | |
