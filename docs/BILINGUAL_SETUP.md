# Bilingual (English / Arabic) and Theme Setup

## How the locale is chosen

1. `App\Http\Middleware\SetLocale` runs in the `web` group on every request.
2. It uses `session('locale')` if it is one of the keys in `config('app.locales')`.
3. Otherwise it falls back to the browser's `Accept-Language` (best match of `en` / `ar`), then `APP_LOCALE`.
4. It sets both the Laravel locale and the Carbon locale, so `translatedFormat()` and `diffForHumans()` output Arabic month names and relative times.

The navbar switcher links to `GET /locale/{locale}` (`App\Http\Controllers\Public\LocaleController`), which stores the choice in the session and redirects back. Unknown locales return 404.

```php
// config/app.php
'locales' => [
    'en' => ['name' => 'English', 'dir' => 'ltr'],
    'ar' => ['name' => 'العربية', 'dir' => 'rtl'],
],
```

## Translation files

| File | Contents |
|---|---|
| `lang/ar.json` | Every interface string, keyed by its English text (279 keys). English needs no JSON file: the key is the text. |
| `lang/{en,ar}/validation.php` | Validation messages + Arabic attribute names (`attributes` array). |
| `lang/{en,ar}/auth.php`, `passwords.php`, `pagination.php` | Framework messages. |

Conventions:

- Views and controllers use `__('English text')` and `__('Text with :placeholder', [...])`.
- Status and role badges go through `Enum::label()` → `__(ucfirst($value))`.
- Category names from the database are passed through `__()` so the six seeded categories render in Arabic; new categories added by staff show as entered.
- Book titles, author names and descriptions are data and are not translated.
- Plurals use `trans_choice()`; Arabic uses explicit ranges (`{0}|{1}|{2}|[3,10]|[11,*]`).

### Adding or changing a string

1. Wrap it in `__()` in the view or controller.
2. Add the same key to `lang/ar.json`.
3. Run the coverage test. It fails and lists any key used in `app/` or `resources/views/` that is missing from `ar.json`:

```bash
php artisan test --filter=test_tc_02_arabic_translation_coverage
```

## Right-to-left layout

`layouts/app.blade.php` reads `config("app.locales.$locale.dir")` and:

- sets `<html lang="ar" dir="rtl">`;
- loads `bootstrap.rtl.min.css` instead of `bootstrap.min.css`, so `me-*`, `ms-*`, `text-start`, `dropdown-menu-end` etc. flip automatically;
- loads the Cairo font from Google Fonts;
- loads the DataTables Arabic language pack (`cdn.datatables.net/plug-ins/1.13.8/i18n/ar.json`) and flips the search box and pager.

Inputs that hold Latin data (email, phone, ISBN, membership number, cover URL) carry `dir="ltr"` so they stay readable in RTL.

## Dark / light theme

- Bootstrap 5.3 colour modes: `<html data-bs-theme="light|dark">`.
- An inline script in `<head>` (before any stylesheet) reads `localStorage.theme`, falling back to `prefers-color-scheme`, and sets the attribute — no flash of the wrong theme on reload.
- The navbar button (`[data-theme-toggle]`) flips the attribute and saves the choice to `localStorage`.
- Views use theme-aware utilities only (`bg-body`, `bg-body-tertiary`, `text-body`, `text-body-secondary`, `text-bg-*`); no hard-coded `bg-white` / `text-dark`.

## Tests

`tests/Feature/Tc02RoleAccessControlTest.php`:

- **TC-02.12** switches to Arabic, asserts `dir="rtl"`, the RTL stylesheet, an Arabic heading and an Arabic validation message, then rejects an unsupported locale.
- **TC-02.13** scans `app/` and `resources/views/` for `__()` / `trans_choice()` keys, plus enum labels and seeded category names, and fails if any is missing from `lang/ar.json`.
