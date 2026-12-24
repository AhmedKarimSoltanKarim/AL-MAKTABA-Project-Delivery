# AL-MAKTABA — Library Management System

Laravel 10 + PostgreSQL library system with a public catalogue, member portal, circulation desk and administration area. English and Arabic (RTL), light and dark themes.

## Quick start

```bash
composer install
cp .env.example .env && php artisan key:generate
# set DB_* in .env (PostgreSQL 15)
php artisan migrate --seed
php artisan serve
```

| Role | Email | Password |
|---|---|---|
| Admin | `admin@almaktaba.test` | `password` |
| Librarian | `librarian@almaktaba.test` | `password` |
| Member | `member@almaktaba.test` | `password` |

## Scheduler

`library:sweep` runs hourly. It marks overdue loans, expires lapsed reservation holds and passes each freed copy to the next member in the queue. Laravel only runs scheduled commands when `schedule:run` is triggered every minute:

```bash
# Linux / macOS (crontab -e)
* * * * * cd /path/to/AL-MAKTABA-LARAVEL_PROJECT && php artisan schedule:run >> /dev/null 2>&1

# Windows: Task Scheduler, trigger "Daily, repeat every 1 minute indefinitely"
#   Program:   php
#   Arguments: artisan schedule:run
#   Start in:  D:\path\to\AL-MAKTABA-LARAVEL_PROJECT

# Development: keeps running in the foreground, no cron needed
php artisan schedule:work
```

`php artisan schedule:list` shows the schedule. Each run's output is appended to `storage/logs/sweep.log`, and failures are logged to `storage/logs/laravel.log`.

## Tests

```bash
composer test          # SQLite, fast
composer test:pgsql    # PostgreSQL, full suite
```

## Documentation

| Document | Contents |
|---|---|
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | Layers, schema, delete policy, concurrency, business rules, seed data |
| [docs/PAGE_INVENTORY.md](docs/PAGE_INVENTORY.md) | Every route and view with controller, guard and user story |
| [docs/BILINGUAL_SETUP.md](docs/BILINGUAL_SETUP.md) | Arabic/English localisation, RTL, dark mode |
| [docs/TESTING.md](docs/TESTING.md) | Test commands, PostgreSQL setup, TC-01 … TC-07 traceability |
| [docs/SECURITY.md](docs/SECURITY.md) | Security controls and `composer audit` status |
