# CHANGELOG.md

All notable changes to **DiffDeck** are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project aims to follow [Semantic Versioning](https://semver.org/).

**How this file is maintained**
- Add an entry under `## [Unreleased]` as work happens, in the right category
  (`Added` · `Changed` · `Fixed` · `Removed` · `Security`).
- When a milestone ships and is committed, move the relevant items into a new
  version/date section.
- Every entry should be understandable by someone who did not watch the code change.
- Keep this file and `PROJECT_ROADMAP.md` in sync — the roadmap says *what is done*,
  the changelog says *what changed*.

---

## [Unreleased]

### Added
- **Authentication.** Registration, login, logout, forgotten-password and
  reset-password flows built on Laravel's session guard, with dedicated
  controllers in `app/Http/Controllers/Auth` and Form Requests in
  `app/Http/Requests/Auth`.
- **Auth screens.** `AuthLayout` plus `Auth/Login`, `Auth/Register`,
  `Auth/ForgotPassword` and `Auth/ResetPassword`.
- **Dashboard shell.** A minimal authenticated landing page with a log-out
  action and an empty state, ready for the comparison history in a later phase.
- **Design tokens.** DiffDeck's palette (primary, canvas, surface, ink, muted,
  line, and the added/removed/modified change colours) defined as Tailwind v4
  theme tokens in `resources/css/app.css`.
- **UI primitives.** `BaseInput` and `BaseButton`.
- **Tests.** `tests/Feature/Auth/{RegistrationTest,AuthenticationTest,PasswordResetTest}`
  covering screen access, registration, login, lock-out after five failed
  attempts, logout, and the full password reset flow.
- **Comparison data layer.** `Comparison` and `ComparisonResult` models backed by
  the `comparisons` and `comparison_results` migrations — the storage for every
  comparison a user runs and each per-record outcome within it. Both carry
  `user_id` / `comparison_id` foreign keys that cascade on delete, and results
  store old/new values plus the changed fields as JSON so any column set works.
- **`ChangeType` enum.** A backed enum (`added`, `removed`, `modified`,
  `unchanged`) used by both the models and (later) the comparison engine.
- **Factories.** `ComparisonFactory` and `ComparisonResultFactory` (with
  `added` / `removed` / `unchanged` states) for tests.
- **Tests.** `tests/Feature/Database/ComparisonModelsTest.php` and
  `tests/Unit/ChangeTypeTest.php` covering relationships, JSON/enum casts, the
  per-comparison unique record key, and cascade deletes.
- **Tracking documents.** `PROJECT_ROADMAP.md` and this changelog.

### Changed
- The `User` model now has a `comparisons` relationship.
- The database connection is now **MySQL** (`changelith`); `.env.example` was
  updated to match so a fresh checkout connects without guesswork.
- The application name is now **DiffDeck**.
- The root route `/` redirects: guests to the login screen, signed-in users to
  the dashboard. The starter kit's `Welcome` page is no longer routed to.
- `Auth.user` is now typed as `User | null`, because guests have no user.

### Security
- Login is rate limited to five failed attempts per email + IP combination.
- Guests are redirected to the login screen; already-authenticated users are
  redirected away from the login, register and password-reset screens.
- Passwords are stored through the model's `hashed` cast — never in plain text.
- Forgotten-password requests return the same error for unknown addresses as for
  throttled ones, so the screen cannot be used to discover registered emails.

---

## Unreleased template

Use this shape for new entries:

```md
## [Unreleased]

### Added
- ...

### Changed
- ...

### Fixed
- ...

### Removed
- ...

### Security
- ...
```
