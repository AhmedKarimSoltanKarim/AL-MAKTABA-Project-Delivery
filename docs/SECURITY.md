# Security Notes

## Controls in place

- Passwords hashed with Bcrypt (`Hash::make`); profile password changes require `current_password`.
- CSRF token on every state-changing form (`VerifyCsrfToken` in the `web` group).
- Eloquent / query-builder bindings only; the only raw SQL is static DDL in migrations and a constant `selectRaw` aggregate.
- Route guards: `auth`, `role:member`, `role:librarian,admin`, `role:admin` (`EnsureUserHasRole`). Deactivated users are logged out on their next request.
- Mass-assignment: `role_type`, `is_active`, `membership_number` and `available_copies` are not fillable.
- Login throttled (5 failures per email + IP, plus `throttle:10,1` on the route).

## `composer audit` on Laravel 10

`laravel/framework` 10.50.4 is the last 10.x release. Five advisories are reported and none has a 10.x fix:

| Advisory | Severity | Status here |
|---|---|---|
| TokenGuard bypass with non-string credentials | Critical | Not exposed: only the `session` guard is used. Do not enable the `token` guard. |
| XSS on the debug error page | Low | Only with `APP_DEBUG=true`. Production must run with `APP_DEBUG=false`. |
| Temporary signed URL path confusion | Medium | Not exposed: no signed URLs or e-mail verification routes. |
| CRLF injection in the `email` rule (×2) | High | Mitigated: every e-mail field also uses `App\Rules\SafeEmailAddress`. Covered by TC-01.6. |

Clearing the audit requires upgrading to Laravel 12 (works on PHP 8.2).
