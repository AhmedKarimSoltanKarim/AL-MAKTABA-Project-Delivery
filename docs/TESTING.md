# Testing

| Command | Database | Notes |
|---|---|---|
| `composer test` | in-memory SQLite (`phpunit.xml`) | Fast; PostgreSQL-only TC-07.7 and TC-02.1c are skipped. |
| `composer test:pgsql` | `al_maktaba_test` on PostgreSQL (`phpunit.pgsql.xml` + `.env.testing`) | Full suite, including CHECK constraints. |
| `php artisan test --group=TC-03` | SQLite | One test case. |

## Local PostgreSQL

```bash
docker run -d --name al-maktaba-pgsql --restart unless-stopped \
  -e POSTGRES_USER=postgres -e POSTGRES_PASSWORD=<password> -e POSTGRES_DB=al_maktaba_test \
  -p 127.0.0.1:5432:5432 -v al-maktaba-pgdata:/var/lib/postgresql/data postgres:15-alpine
docker exec al-maktaba-pgsql createdb -U postgres al_maktaba   # dev database
```

`.env.testing` (git-ignored) holds the test connection; copy `.env` and set `APP_ENV=testing`, `DB_DATABASE=al_maktaba_test` and the password.

## Traceability

One class per test case in `tests/Feature/`, tagged `#[Group('TC-0n')]`, each method labelled `#[TestDox('TC-0n.x …')]` and named `test_tc_0n_*`.

| Case | Class | Covers |
|---|---|---|
| TC-01 | `Tc01AuthenticationTest` | Registration, Bcrypt, role redirects, inactive accounts, throttling, CRLF email injection |
| TC-02 | `Tc02RoleAccessControlTest` | RBAC per route and role, seeded portals, legacy redirects, catalogue search/sort, member profile, Arabic/RTL, translation coverage |
| TC-03 | `Tc03OutOfStockPreventionTest` | `test_tc_03_out_of_stock_prevention` and non-negative inventory |
| TC-04 | `Tc04FineComputationTest` | `test_tc_04_fine_calculation_accuracy`, day boundaries, settlement |
| TC-05 | `Tc05CheckoutTest` | UC-1 rules and reservations |
| TC-06 | `Tc06ReturnTest` | UC-2, queue promotion on return/cancel/lapse, `library:sweep` and its schedule |
| TC-07 | `Tc07DataIntegrityAndAdministrationTest` | Unique fine, cascade/restrict, CHECK constraint, inventory CRUD, user admin |
