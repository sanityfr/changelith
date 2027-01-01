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
- **Design tokens.** Changelith's palette — warm paper (`canvas`, `surface`,
  `sheet`, `sunken`), ink and muted text, hairline `line`/`line-strong` rules,
  the brand `primary`, and the added/removed/modified change colours with a soft
  tint each — defined as Tailwind v4 theme tokens in `resources/css/app.css`,
  together with the three type families the interface is set in: Instrument Sans
  for prose, Instrument Serif for display and JetBrains Mono for data. The fonts
  are self-hosted through Vite, so the app fetches none at runtime.
- **UI primitives.** `BaseInput`, `BaseButton`, `BaseBadge` and `BaseTable`.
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
- **Comparison workflow — upload (wizard step 1).** `ComparisonUploadController`
  and `StoreComparisonUploadRequest` stage both CSV files on the private `local`
  disk under `drafts/{uuid}`, keyed by a session pointer, and validate each one
  (readable CSV, size limit, row limit) with its own message. Uploading again
  replaces the previous draft. `Create.vue` and `FileDropzone.vue` are the UI.
- **File preview (step 2).** `ComparisonPreviewService` describes each file —
  headers, sample rows, row and column counts, malformed-row count and detected
  encoding — and reports which columns the two files share and which are unique
  to one side. `FilePreview.vue` renders the tables and flags the unique columns.
- **Configure & run (steps 3–4).** `Configure.vue` lets the user pick the
  identifier column, the compared columns and the normalization options.
  `ValidIdentifierColumn` rejects an identifier that is missing from either file
  or that has empty or duplicate values, naming the offending rows.
  `ComparisonRunner` then parses, compares, stores the results in 500-row batches,
  archives the staged files against the new comparison and clears the draft.
- **Results & details (steps 5–6).** `Show.vue` shows the added / removed /
  modified / unchanged summary cards and a results table that can be filtered by
  change type, searched by identifier and paged; each record expands to an
  old-versus-new view that highlights the changed columns.
- **CSV report download (step 7).** `ComparisonExportController` rebuilds the
  comparison from its stored results and streams the RFC 4180 export.
- **`ComparisonPolicy`.** Viewing and deleting a comparison is restricted to the
  user who owns it.
- **Tests.** `tests/Feature/Comparisons/{ComparisonUploadTest,ComparisonConfigureTest,ComparisonRunTest,ComparisonShowTest,ComparisonDraftStoreTest}.php`.
- **Comparison history.** `Comparisons/Index` lists every comparison a user has
  run, newest first and paginated, each row linking through to its stored
  results and offering a delete action. Deleting a comparison removes its
  archived uploads from the private disk and cascade-deletes its stored results.
- **Dashboard overview.** The dashboard now totals how many comparisons a user
  has run and how many records were analyzed, breaks the changes down into
  added / removed / modified / unchanged across every comparison, and lists the
  five most recent ones. New users see a friendly empty state with a quick
  "New comparison" action.
- **Tests.** `tests/Feature/DashboardTest.php` and
  `tests/Feature/Comparisons/{ComparisonIndexTest,ComparisonDestroyTest}.php`.
- **Export & security tests.** `tests/Feature/Comparisons/ComparisonExportTest.php`
  covers the export route end to end — guests are redirected, the owner receives
  a `text/csv` attachment whose headers and first row match the stored results,
  and another user is forbidden. `tests/Feature/Comparisons/ComparisonSecurityTest.php`
  asserts that a staged upload and an archived comparison are written to the
  private `local` disk and never to the public one.
- **Mobile card layouts.** Below the `sm` breakpoint the comparison history and
  the results table now render as stacked cards instead of squeezing a wide
  table onto a narrow screen. Each card keeps the same information — file names,
  change-type badges and dates for history; identifier, change summary and the
  expanding old-versus-new detail for results — and reuses the tables' action
  and difference components rather than duplicating them.
- **README and sample data.** `README.md` documents what Changelith is, its
  features, the tech stack, requirements, first-time setup (`composer setup`),
  the dev environment (`composer dev`) and the quality gates, plus a step-by-step
  demo walkthrough. `samples/customers-old.csv` and `samples/customers-new.csv`
  are a ready-made pair for that walkthrough: run together they produce exactly
  1 added, 1 removed, 1 modified and 3 unchanged records, and with the number and
  date rules turned off one more record reads as modified — which is why
  normalization matters. The README explains how to capture screenshots; none
  are committed yet.
- **MIT license.** Added a `LICENSE` file (MIT), matching the declaration in
  `composer.json`, so the project can be published.
- **Queued comparisons (Phase Two, G1).** Running a comparison no longer happens
  inside the HTTP request: the run step creates the comparison, archives both
  uploads under it and dispatches a `RunComparison` job (`app/Jobs`), so a worker
  does the parsing and comparing and a large file cannot time out the request.
  `ComparisonRunner` is split into `start()` (the request half) and `execute()`
  (the worker half); the two halves never call each other, so the queue driver
  stays swappable. `composer dev` already runs a queue listener, so no new
  infrastructure was needed.
- **`ComparisonStatus` enum and lifecycle columns.** A comparison now carries a
  real status — `pending`, `processing`, `completed`, `failed` — plus the reason
  it failed and the set of columns it compared. The enum exposes `label()` and
  `isInProgress()`; the migration adds `compared_columns` and `failure_reason` and
  changes `status`'s default from `completed` to `pending`, and the model casts it.
- **Processing and failure states in the UI.** The results screen for a
  comparison that has not finished shows a "Comparison in progress" panel with a
  Refresh action (never a fake percentage), and a failed comparison shows a banner
  with the reason it failed and a link to start a new comparison. The comparison
  history and the dashboard's recent list badge anything that is not `completed`
  and show a dash instead of `+0 −0 ~0` for a row that has not run yet.
- **Tests for the queued lifecycle.** `tests/Feature/Comparisons/ComparisonLifecycleTest.php`
  covers the dispatch and the `pending` row, the `processing → completed`
  transition, results being stored by the worker, a comparison failing when an
  archived upload cannot be read, the generic reason used when a job exhausts its
  attempts, and deleting a comparison before it has run;
  `tests/Unit/ComparisonStatusTest.php` covers the enum. Export `409`s and the
  show-screen status/failure props are covered in the existing feature tests.
- **Retries and back-off for queued comparisons (Phase Two, G2).** A comparison
  that fails for a transient reason is now retried up to three times, waiting
  15 seconds before the second attempt and 60 before the third, instead of
  giving up on the first failure. A failure the files can never satisfy — a
  missing, empty or repeated identifier — is recognised immediately and marked
  failed with its reason, so the user is not made to wait through retries that
  would reach the same answer. A comparison deleted while its job was still
  waiting is quietly dropped.
- **Re-run a failed comparison.** A comparison that failed can be run again from
  its results screen with a single click: the archived uploads and the chosen
  configuration are reused, and any partial results are cleared first. If the
  scheduled cleanup has already removed the files, the screen says so and asks
  for a fresh upload instead.
- **Tests.** `tests/Feature/Comparisons/ComparisonRetryTest.php` covers the retry
  route (owner-only access, the refusal when the uploads are gone, and that the
  comparison is cleared and re-queued), and `ComparisonLifecycleTest` was
  extended for the permanent-versus-transient failure split and the final
  failure reason.
- **Real progress for queued comparisons (Phase Two, G3).** A comparison that is
  running now reports how far it has got in honest numbers: the step it is on
  (comparing the records, or storing the results) and a count of rows read out
  of the real total — the two files' row counts added together, known before the
  work starts. Progress is written only every 500 rows, so a fast run makes a
  handful of writes rather than one per record, and it is cleared the moment the
  run finishes, fails or is re-queued. The results screen shows the count and a
  progress bar while a comparison is in flight — and refreshes itself every two
  seconds — falling back to the plain "in progress" message until the first real
  count arrives. It never shows a made-up percentage.
- **Tests.** `tests/Unit/ComparisonPhaseTest.php` and
  `tests/Unit/Services/ComparisonProgressTest.php` cover the new phase enum and
  that every row of both files is reported once with the correct total,
  `ComparisonShowTest` covers the progress a run exposes (and that a settled run
  reports none), and `ComparisonLifecycleTest` asserts progress is cleared once
  a worker completes.
- **Advanced normalization for real-world dirty data (Phase Two, G4).** The
  "Normalize numbers" and "Normalize dates" options now recognise the shapes
  real spreadsheet exports use. With numbers on, a currency symbol is stripped
  (`"$1,000"` and `1000` are equal), both grouping conventions are read
  (`1,234.50` and `1.234,50` both equal `1234.5`), and an accounting negative in
  parentheses (`(1,234.50)`) is read as `-1234.5`. With dates on, dotted dates
  (`2024.01.02`), two-digit years (`02/01/24` → `2024-01-02`) and full
  timestamps (`2024-01-02 13:45:00` and `2024-01-02T13:45:00Z` → `2024-01-02`)
  are all understood. No new options were added — the same two toggles drive the
  wider behaviour — and a value is still only rewritten when a rule clearly
  recognises it, so anything the normalizer is unsure about passes through
  unchanged. Encoding detection was already covered by `CsvParserService`, so it
  needed no change.
- **Tests.** `tests/Unit/Services/CsvNormalizerServiceTest.php` gained cases for
  currencies, both grouping conventions and accounting negatives on the number
  side, and dotted dates, two-digit years and timestamps on the date side.
- **Abandoned-draft cleanup on a schedule (Phase Two, G5).** An upload wizard
  that is never finished no longer leaves its staged files on the disk forever.
  A daily scheduled command, `changelith:prune-drafts`, deletes any
  `drafts/{uuid}` folder untouched for longer than `changelith.draft_retention_days`
  (env `CHANGELITH_DRAFT_RETENTION_DAYS`, default 7 days) and prints how many it
  removed. A draft that was actually run has already moved into its comparison's
  own folder, so only abandoned wizards are affected — a finished comparison's
  archived uploads are never removed.
- **Tests.** `tests/Feature/Console/PruneComparisonDraftsTest.php` covers the
  retention window (old folders pruned, recent ones kept), a custom window, the
  reported count and the empty case.
- **Shareable read-only links (Phase Two, G6).** A finished comparison can be
  handed off with an unguessable public URL (`/share/{token}`) that needs no
  account: the page shows the same summary, filters and paginated results, and
  the same CSV report can be downloaded from it. The owner creates the link from
  the results screen and can revoke it at any time; a revoked or unknown token
  is a 404. The per-comparison `share_token` is nullable and unique, so a private
  comparison has no public page. The shared payload is built by one
  `ComparisonPresenter`, so the owner's screen and the public page stay in step.
- **Tests.** `tests/Feature/Comparisons/ComparisonSharingTest.php` covers link
  creation (and that creating it again keeps the same token), refusal for an
  unfinished or another user's comparison, revocation, guest access to the shared
  page and its CSV, and the 404 for unknown or revoked tokens, and the rate limit
  on the public routes.
- **Production deployment documentation (H2).** The README's new *Deployment*
  section covers the production build, `migrate --force` and the two long-running
  pieces the app needs: a supervised `queue:work` process (comparisons run on the
  queue) and the `schedule:run` cron entry that prunes abandoned drafts. It also
  records that uploads stay on the private disk.
- **A public marketing site.** `MarketingController` serves `/` for guests,
  rendering `Marketing/Home` inside a new `MarketingLayout`: a sticky top nav, a
  hero with a product preview, how-it-works steps, a ruled feature list, the four
  change types, a privacy panel, an FAQ and closing calls to action. A signed-in
  visitor is redirected to the dashboard instead of seeing the pitch.
- **`AppPreview` component.** A markup-only preview of a finished comparison —
  a window title bar, a composition ribbon, a tally of the four marks and a
  record table — shown on the landing page. Drawing it in markup rather than
  shipping a screenshot means it cannot drift from the shipped UI.
- **Tests.** `tests/Feature/ExampleTest.php` proves guests get the landing page
  (`Marketing/Home`) and an authenticated visitor hitting `/` is redirected to
  the dashboard.

### Changed
- **The whole interface was redesigned around one art direction (ADR-26).** The
  product's own vocabulary is the diff — rows, columns, values, marks — so the
  UI now borrows the language of print: warm paper instead of grey, hairline
  rules instead of boxes and shadows, a serif for headings, a monospace for
  every value, count and identifier, and a sans for prose. The four change
  colours keep their meaning and gain the shorthand marks `+` `−` `~` `=`.
  Every page is composed for its own purpose rather than from a single shared
  card grid: the landing page leads with a real product preview instead of a
  centred heading over a floating screenshot; the dashboard leads with the
  comparison workflow and a ruled ledger of figures instead of four KPI cards;
  the results screen keeps its table and marks as the centrepiece instead of
  heading a table with statistic cards. The redesign reaches every surface —
  marketing, app shell, auth screens, the upload/configure wizard, the history
  index, the results screen and the public share page — and changes nothing
  behind them: no route, schema, engine or comparison behaviour moved.
- **The results screen has one summary component again.** `ComparisonFilters`
  and `ComparisonSummaryCards` were replaced by a single `ComparisonSummary` —
  a composition ribbon and four mark filters, each carrying the count for its
  change type — which the owner's results screen and the public share page both
  render, so the two can no longer describe the same comparison differently.
- **The authenticated app shell was rebuilt.** `AppLayout` is now a ruled
  navigation column (Overview and Comparisons, the active one marked with a
  rule), a serif wordmark, a header carrying the primary **New comparison**
  action, and feedback shown as rule-marked notes rather than floating toasts. A
  user menu holds the name, email and log-out action, and the shell title above
  each page is a small uppercase label rather than a second heading.
- **The dashboard was rebuilt around the workflow rather than around
  statistics.** It opens with a greeting, teaches the upload → configure → run →
  results loop to someone who has never run a comparison, shows the four figures
  as one ruled ledger (comparisons run, records compared, changes detected,
  records unchanged), and pairs the recent-comparisons table with a
  change-composition panel built from the user's real match rate. The
  recent-comparisons table itself is unchanged.
- **The public marketing page is an editorial composition instead of a
  template.** A 5/7 asymmetric hero leads with the product preview and an ink
  call to action; the steps band carries mono `01/02/03` figures on rules; the
  features are a ruled list rather than a six-up card grid; the four change
  types own a full-width band with a composition ribbon; the privacy section is
  numbered ruled items; the FAQ sits under a band header; the closing call to
  action is left-aligned at the page foot.
- **The home route is now a controller, not a closure.** Guests see the marketing
  page; a signed-in visitor is redirected to the dashboard (it previously
  redirected everyone to the login screen). With no closure left in
  `routes/web.php`, `php artisan route:cache` now works, and the README's
  deployment step caches routes alongside configuration and views.
- **The in-progress panel now shows real progress (Phase Two, G3).** Where it
  previously showed only a status message and a Refresh button, the results
  screen now shows the current step with a row count and a progress bar while a
  comparison is running, and polls for updates on its own (every two seconds,
  while the comparison is `pending` or `processing`). Nothing is shown until a
  real count exists, so the panel never guesses.
- **Comparisons now run in the background (ADR-17), which revisits ADR-04.**
  Running a comparison returns as soon as its `pending` row exists, and the
  results screen shows the in-progress state until a worker finishes. The run
  step no longer waits for the comparing to happen, and the identifier rules are
  still checked on the form before anything is queued, so a bad identifier column
  is rejected immediately rather than failing in the background.
- **Exporting a comparison that has not finished now returns `409`.** A queued
  comparison has nothing to export, so the export link is hidden until the status
  is `completed` and the route refuses the request rather than handing back an
  empty CSV.
- **Normalization options are now documented.** `NormalizationOptions` spells out
  each option's default and exact effect, and the order in which the rules are
  applied, so any comparison can be explained from its stored
  `comparison_options`.
- The `User` model now has a `comparisons` relationship.
- The **"All comparisons"** navigation item now links to the comparison history
  instead of showing a disabled "Soon" placeholder.
- One-shot feedback (such as "Comparison deleted.") is now shared from the server
  and shown as a dismissible banner in `AppLayout`. Error feedback uses the same
  mechanism, so a message such as "the uploaded files are no longer stored" is
  shown where the user is rather than being lost.
- **Comparison controllers consolidated.** The comparison history, results, delete
  and export actions moved out of four single-purpose controllers
  (`ComparisonIndexController`, `ComparisonShowController`,
  `ComparisonDestroyController`, `ComparisonExportController`) into a single
  `ComparisonController`. Route names and behaviour are unchanged; the
  upload → configure → run wizard keeps its own controllers because it is a
  separate, stateful flow. See ADR-16 in the roadmap.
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

### Removed
- `resources/js/pages/Welcome.vue` — the unrouted Laravel starter page, deleted
  now that the public `/` route renders the marketing site.
- `resources/js/components/comparison/ComparisonFilters.vue` and
  `ComparisonSummaryCards.vue` — the two halves of the results header, replaced
  by the single `ComparisonSummary` (ADR-26).
- `resources/js/components/ui/BaseModal.vue`, `EmptyState.vue` and
  `LoadingState.vue` — three primitives nothing imported. Each screen composes
  the empty or in-progress state it actually needs where it is used.

### Fixed
- **A comparison's browser tab now shows the comparison's name.** The results
  page declared its title above the layout, and Inertia keeps the title of the
  last-mounted provider, so the layout's own title ("Comparisons") won and the
  name was never seen. The page's title is now declared inside the layout's
  slot, with a comment recording the rule so it is not undone by accident.

### Security
- Login is rate limited to five failed attempts per email + IP combination.
- Guests are redirected to the login screen; already-authenticated users are
  redirected away from the login, register and password-reset screens.
- Passwords are stored through the model's `hashed` cast — never in plain text.
- Forgotten-password requests return the same error for unknown addresses as for
  throttled ones, so the screen cannot be used to discover registered emails.
- Comparisons and their uploaded files are private to their owner: the results,
  export and delete routes pass through `ComparisonPolicy`, and every upload is
  validated for type, size and row count before it is stored on the private disk.
- Deleting a comparison is owner-only, and it removes the comparison's archived
  files from the private disk as well as its stored results.
- A shared comparison is reachable only through its exact token and is strictly
  read-only: the public page and its CSV download never expose the owner's run
  state (the failure reason or progress), and only the owner can create or revoke
  the link.
- The public share routes — `/share/{token}` and its CSV download, the app's only
  unauthenticated read surface — are rate limited to 60 requests a minute per IP
  (H1, ADR-24).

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
