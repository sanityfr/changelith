# CHANGELOG.md

All notable changes to **Changelith** are documented in this file.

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
- **Design tokens.** Changelith's palette (primary, canvas, surface, ink, muted,
  line, and the added/removed/modified change colours) defined as Tailwind v4
  theme tokens in `resources/css/app.css`.
- **UI primitives.** `BaseInput`, `BaseButton`, `BaseBadge`, `BaseModal`,
  `BaseTable`, `EmptyState` and `LoadingState`. The loading state is a spinner
  with an optional detail line — never a fake percentage.
- **TypeScript types.** `types/user.ts` (`User`), `types/comparison.ts`
  (`ChangeType`, `ComparisonStatus`, `ComparisonOptions`, `Comparison`,
  `ComparisonResult`) and a barrel, mirroring the server-side models and enums.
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
- **CSV parser (`CsvParserService`).** Reads a header row and positional data
  rows from a CSV file, strips a UTF-8 byte-order mark, converts common
  single-byte encodings (Windows-1252 / ISO-8859-1) to UTF-8, skips blank lines,
  keeps quoted fields intact, and reports rows whose column count does not match
  the header instead of failing. `ParsedCsv` carries the result.
- **Value normalizer (`CsvNormalizerService`).** Applies configurable rules —
  trim whitespace, empty-as-null, numeric equivalence (`1,000` = `1000`), and
  date equivalence (`02/01/2024` = `2024-01-02`) — to produce a canonical value
  for comparison. Rules are described by the `NormalizationOptions` value object,
  which round-trips to the `comparison_options` column.
- **Tests.** `tests/Unit/Services/{CsvParserServiceTest,CsvNormalizerServiceTest}.php`.
- **Comparison engine (`ComparisonService`).** Matches two parsed files by a
  chosen identifier column using two keyed maps — one lookup per record, so the
  work grows with the number of rows rather than the product of the two files'
  sizes. It classifies every record and refuses to guess: a missing identifier
  column, or identifier values that are empty or repeated, raises a
  `ComparisonException` instead of silently producing a wrong answer.
- **`DifferenceClassifier`.** The single place that decides *what* a difference
  means — added, removed, modified or unchanged — and, for a modification, the
  exact list of columns that changed. Kept apart from the matching so the rule
  can be read and tested on its own.
- **Result value objects.** `RowDifference` (one record's old/new normalized
  values, change type and changed columns), `ComparisonSummary` (the four tallies
  that mirror the `total_*` columns), and `ComparisonOutcome` (differences +
  summary + the columns compared).
- **Tests.** `tests/Unit/Services/{ComparisonServiceTest,DifferenceClassifierTest}.php`.
- **CSV export (`ComparisonExportService`).** Turns a comparison's results into a
  downloadable report: one row per record carrying the identifier, what happened
  to it, which columns changed, and the old and new value of every compared
  column. Output follows RFC 4180 (comma-separated, quotes doubled, CRLF record
  separators, no non-standard backslash escaping) so it opens cleanly in a
  spreadsheet and reads back identically through any conforming CSV parser.
- **Tests.** `tests/Unit/Services/ComparisonExportServiceTest.php`.
- **Edge-case coverage.** `tests/Unit/Services/ComparisonEdgeCasesTest.php` pins
  down how the engine behaves on the awkward inputs the brief calls out: columns
  in a different order, columns left out of the comparison, whitespace-only and
  empty-versus-blank values, numerically and date-formatted values, a
  Windows-1252 file compared against a UTF-8 file, malformed rows, a column that
  exists in only one file, and case-sensitive header names. No production change
  was needed — the parser, normalizer and classifier already handle every case.
- **Tracking documents.** `PROJECT_ROADMAP.md` and this changelog.

### Changed
- **App shell.** `AppLayout` — a sidebar + header layout with an off-canvas
  mobile nav, active-item highlighting, and a "Soon" state for routes that do
  not exist yet. The dashboard now renders inside it with an empty state.
- **Normalization options are now documented.** `NormalizationOptions` spells out
  each option's default and exact effect, and the order in which the rules are
  applied, so any comparison can be explained from its stored
  `comparison_options`.
- The `User` model now has a `comparisons` relationship.
- The database connection is now **MySQL** (`changelith`); `.env.example` was
  updated to match so a fresh checkout connects without guesswork.
- The application name is now **Changelith** (`APP_NAME`, `.env.example`, and the
  page titles that read from it).
- **Renamed the engine namespace:** `App\Services\DiffDeck` → `App\Services\Changelith`
  to match the product name. All imports, tests, and the avatar mark (`D` → `C`)
  were updated; a case-insensitive search for the old name now returns nothing.
- The root route `/` redirects: guests to the login screen, signed-in users to
  the dashboard. The starter kit's `Welcome` page is no longer routed to.
- `Auth.user` is now typed as `User | null`, because guests have no user.
- `CHANGELOG.md` and `PROJECT_ROADMAP.md` are excluded from the project
  formatter (`vite.config.ts`), so the hand-maintained tracking docs are never
  reflowed.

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
