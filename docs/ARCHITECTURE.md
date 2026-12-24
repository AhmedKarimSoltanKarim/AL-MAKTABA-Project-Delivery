# Architecture

Laravel 10 · PHP 8.2 · PostgreSQL 15 · Blade + Bootstrap 5.3 + DataTables.

## Layers

```
routes/web.php ──► middleware (web, auth, role:*, SetLocale)
                     │
                     ▼
Controllers  (thin: validate via FormRequest, call a service or model, pick a view)
  Auth\AuthController            Public\CatalogController, MemberPortalController, LocaleController
  Librarian\TransactionController, InventoryController            Admin\AdminController
                     │
                     ▼
Services     CirculationService  — checkout, return, reserve, cancel, settle fine, sweep
             FineCalculatorService — days overdue, fine amount
                     │
                     ▼
Models       User · Category · Author · Book · BorrowRecord · Reservation · Fine   (UUID keys, enum casts)
```

## Schema

| Table | Key columns | Constraints |
|---|---|---|
| `users` | `role_type` (visitor/member/librarian/admin), `membership_number`, `is_active` | unique `email`, unique `membership_number` |
| `categories` | `name`, `slug` | unique `name`, unique `slug` |
| `authors` | `name`, `nationality` | |
| `books` | `isbn`, `total_copies`, `available_copies`, `cover_url` | unique `isbn`; CHECK `0 <= available_copies <= total_copies`; trigram (`pg_trgm`) GIN indexes on `books.title`, `isbn`, `publisher` and `authors.name` for `ILIKE` substring search; indexes on `author_id`, `category_id` |
| `borrow_records` | `user_id`, `book_id`, `issued_by`, `received_by`, `borrowed_at`, `due_at`, `returned_at`, `status` | CHECK dates are ordered |
| `reservations` | `user_id`, `book_id`, `reserved_at`, `expires_at`, `status` | partial unique index: one *pending* reservation per member per book |
| `fines` | `borrow_record_id`, `days_overdue`, `amount`, `status`, `settled_by` | unique `borrow_record_id` (a loan has 0 or 1 fine); CHECK `amount >= 0` |

CHECK constraints, the partial index and the trigram indexes are created only on PostgreSQL.

### Delete policy

| Relationship | On delete |
|---|---|
| `reservations.user_id`, `reservations.book_id`, `fines.borrow_record_id` | CASCADE |
| `borrow_records.user_id`, `.book_id`, `.issued_by`, `.received_by`, `fines.settled_by` | RESTRICT |
| `books.category_id`, `books.author_id` | RESTRICT |

Users with any circulation history are deactivated instead of deleted (`User::hasCirculationHistory()`).

## Concurrency (NFR-06)

Every state change in `CirculationService` runs in `DB::transaction(..., 3)` and re-reads its rows with `lockForUpdate()`:

- **checkout**: lock member → lock book → eligibility checks → conditional `decrement` (`WHERE available_copies > 0`) → create loan.
- **return**: lock loan → lock book → guarded `increment` (`WHERE available_copies < total_copies`) → fine via `FineCalculatorService` → start the next reservation's pickup window.

Locks are always taken in the same order (user → book, loan → book) so concurrent desks serialise instead of deadlocking. The conditional decrement plus the PostgreSQL CHECK constraint mean stock can never go negative even if a code path skips the lock.

## Business rules (`config/library.php`)

| Setting | Env | Default |
|---|---|---|
| Loan period | `LIBRARY_LOAN_PERIOD_DAYS` | 14 days |
| Max active loans | `LIBRARY_MAX_ACTIVE_LOANS` | 5 |
| Fine per day | `LIBRARY_FINE_PER_DAY` | 0.50 |
| Borrowing blocked at unpaid fines ≥ | `LIBRARY_FINE_BLOCK_THRESHOLD` | 10.00 |
| Reservation pickup window | `LIBRARY_RESERVATION_HOLD_DAYS` | 3 days |

`php artisan library:sweep` (scheduled hourly, 10-minute overlap lock, output in `storage/logs/sweep.log`) marks overdue loans, expires uncollected reservations and promotes the next member in each affected queue. The schedule only runs if the OS triggers `php artisan schedule:run` every minute (see README).

## Seed data

`database/data/catalog.php` holds 42 real books across seven categories (Arabic literature, Islamic studies, computer science, engineering, history, philosophy, science). Every ISBN was checked against openlibrary.org. Covers load by ISBN from the Open Library Covers API, the only free source of actual cover art keyed by ISBN (Unsplash has stock photos, not covers; Wikimedia hosts few covers, most under fair-use terms). A missing cover falls back to a book icon. The seeder also creates a short circulation history (two overdue loans, one late return with a fine, one reservation) so the dashboards have data.
