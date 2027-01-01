# PROJECT_ROADMAP.md

**Project:** Changelith — "Compare files. Understand every change."
**Purpose of this file:** The single source of truth for what is built, what is next, and why decisions were made. If this file and the code disagree, the code is not yet "done" — the roadmap is updated only after a feature works and its tests pass.

---

## 0. HOW THIS FILE IS MAINTAINED

1. Every task moves through: `Not Started → In Progress → Completed` (or `Blocked`).
2. A task is marked **Completed** only when it is functional *and* its relevant tests pass.
   Creating a page, button, or migration alone is **not** completion.
3. Whenever a meaningful milestone is reached, in the same session:
   - Update the task status in the backlog tables below.
   - Add/refresh an entry in **§4 Development Progress Log**.
   - Add a row to **§2.3 Architectural Decisions** if a new decision was made.
   - Record the **Git commit hash** for that milestone.
4. `CHANGELOG.md` records *what changed for the reader*; this file records *what is done and what is next*. They are updated together.
5. No feature from **§3 Phase Two** starts until the MVP in **§2** is complete.

**Status legend:** `Not Started` · `In Progress` · `Completed` · `Blocked`

---

## 1. PROJECT SNAPSHOT (as inspected on 2026-12-29)

| Item | Value |
| --- | --- |
| Product | Changelith (CSV comparison platform) |
| Working dir | `c:\Users\HP\Herd\changelith` |
| Laravel | 13.49.0 |
| PHP | 8.5.13 |
| Inertia (server / client / vite) | `inertiajs/inertia-laravel ^3.0` · `@inertiajs/vue3 ^3.0` · `@inertiajs/vite ^3.0` |
| Vue | ^3.5 |
| TypeScript | ^5.2 (strict) |
| Tailwind CSS | ^4.1 (CSS-first, `@tailwindcss/vite`) |
| Build tool | `vite-plus` (`vp`) wrapping Vite 8 |
| Testing | Pest ^5.5 + `pest-plugin-laravel`, phpunit (sqlite `:memory:`) |
| Static analysis / style | Larastan (phpstan) · Pint · `vue-tsc` |
| Route helpers | Laravel Wayfinder (`resources/js/routes`, `resources/js/actions`) |
| Database | **MySQL** (`changelith` @ `127.0.0.1:3306`) — see `.env` |
| App URL | `http://changelith.test` (Laravel Herd) |
| Git | **Initialized** — baseline `3d9cceb` |
| Auth scaffolding | **Session auth built in-house**: register / login / logout / password reset |

---

## 2. MVP DEVELOPMENT

### 2.1 Phase Tracker

| Phase | Name | Status |
| --- | --- | --- |
| P0 | Project inspection & documentation | Completed |
| P1 | Project inspection & architecture (confirmed plan) | Completed |
| P2 | Backend foundation (database, models, auth, storage, requests, policies) | Completed |
| P3 | CSV parsing & comparison engine (+ tests) | Completed |
| P4 | Frontend foundation (layout, components, types, dashboard) | Completed |
| P5 | Comparison workflow (upload → preview → configure → run → results → details) | Completed |
| P6 | Export & history (export, history, reopen, delete, secure files) | Completed |
| P7 | Quality & polish (responsive, states, tests, security, docs) | Completed |
| P8 | GitHub publication (README, screenshots, samples, demo plan) | Completed |

### 2.2 MVP Backlog

#### A. Authentication & Dashboard

| ID | Task | Status | Depends on |
| --- | --- | --- | --- |
| A1 | Auth approach decided (hand-built session auth over a starter kit) | Completed | — |
| A2 | Registration (validation, hashing, auto-login) | Completed | A1 |
| A3 | Login / logout (rate limiting, session regeneration) | Completed | A1 |
| A4 | Forgot password / reset flow (broker, tokens, email) | Completed | A1 |
| A5 | Auth layout (separate, clean) | Completed | A1 |
| A6 | Dashboard overview: total comparisons, total records analyzed, recent comparisons | Completed | D1, P4 |
| A7 | Dashboard empty state for new users + quick "New comparison" action | Completed | A6 |
| A8 | Per-user data isolation (own comparisons & files only) + policy + tests | Completed | D1, D2 |
| A9 | Auth feature tests (screen access, login, lockout, logout, reset flow) | Completed | A2–A4 |

#### B. Comparison Workflow (Wizard)

| ID | Task | Status | Depends on |
| --- | --- | --- | --- |
| B1 | Step 1 – Upload (drag & drop + picker, filename/size, replace, backend CSV validation, size & row limits) | Completed | P2 |
| B2 | Step 1 – Validation messages (non-CSV, too large, unreadable) | Completed | B1 |
| B3 | Step 2 – File preview (headers, sample rows, row/col counts, name/size) | Completed | C1 |
| B4 | Step 2 – Structure warnings (missing / extra columns) | Completed | B3 |
| B5 | Step 3 – Configure (identifier column, compared columns, excluded columns, empty-value handling, review) | Completed | B3 |
| B6 | Step 3 – Identifier validation (duplicates + empty identifiers, with row numbers) | Completed | C1 |
| B7 | Step 4 – Run comparison (synchronous, honest loading state) | Completed | C3 |
| B8 | Step 5 – Summary cards (added / removed / modified / unchanged) | Completed | B7 |
| B9 | Step 5 – Results table (filter by category, search, paginated) | Completed | B7 |
| B10 | Step 6 – Record difference details (old vs. new, visual indicators, added/removed/unchanged views) | Completed | B9 |
| B11 | Step 7 – Export CSV report (id, category, changed fields, old/new values, correct escaping) | Completed | C5 |

#### C. Comparison Engine (core)

| ID | Task | Status | Depends on |
| --- | --- | --- | --- |
| C1 | `CsvParserService` (headers, rows, encoding handling, malformed-row detection) | Completed | P2 |
| C2 | `CsvNormalizerService` (configurable: trim, empty vs null, numbers, dates) | Completed | C1 |
| C3 | `ComparisonService` (identifier-keyed matching, O(n+m)) | Completed | C1, C2 |
| C4 | `DifferenceClassifier` (added / removed / modified / unchanged + changed fields) | Completed | C3 |
| C5 | `ComparisonExportService` (RFC-4180-safe CSV) | Completed | C4 |
| C6 | Edge cases: duplicate ids, empty ids, missing columns, column reorder, empty vs null, numeric formats, whitespace, date formats, ignored columns, malformed CSV, encodings | Completed | C4 |
| C7 | Normalization options are configurable and each option's effect is documented | Completed | C2 |

#### D. Database

| ID | Task | Status | Depends on |
| --- | --- | --- | --- |
| D0 | MySQL database configured and baseline migrations applied | Completed | — |
| D1 | `comparisons` migration + model (`user_id`, file names/paths, `identifier_column`, `comparison_options` JSON, `status`, totals) | Completed | P2 |
| D2 | `comparison_results` migration + model (`comparison_id`, `record_key`, `change_type`, `old_values`/`new_values`/`changed_fields` JSON) | Completed | P2 |
| D3 | Indexes + foreign keys + cascade delete behaviour | Completed | D1, D2 |
| D4 | Chunked inserts for large result sets (avoid memory blowups) | Completed | D2 |

#### E. Frontend

| ID | Task | Status | Depends on |
| --- | --- | --- | --- |
| E1 | Changelith Tailwind v4 theme tokens (palette, surfaces, semantic change colors) | Completed | — |
| E2 | `AppLayout` (sidebar + header + responsive mobile nav) | Completed | E1 |
| E3 | `AuthLayout` | Completed | E1 |
| E4 | UI primitives: `BaseButton`, `BaseInput`, `BaseModal`, `BaseBadge`, `BaseTable`, `EmptyState`, `LoadingState` | Completed | E1 |
| E5 | Comparison components: `FileDropzone`, `FilePreview`, `ComparisonSummaryCards`, `ComparisonResultsTable`, `ChangeTypeBadge`, `RecordDifference`, `ComparisonFilters` | Completed | E4 |
| E6 | Pages: Dashboard, Comparisons (Index/Create/Configure/Show), Auth (a `Comparisons/Processing` page and a `Settings` page are out of MVP scope — Processing belongs to Phase Two queued jobs, G2) | Completed | E2, A2–A4 |
| E7 | TypeScript types: `comparison.ts`, `user.ts` (+ `index.ts` barrel) | Completed | — |
| E8 | Responsive behaviour (cards instead of shrunken tables on mobile) | Completed | E6 |

#### F. Quality

| ID | Task | Status | Depends on |
| --- | --- | --- | --- |
| F1 | Feature tests: CSV parsing (valid/empty/invalid/missing headers/malformed rows) | Completed | C1, C6 |
| F2 | Feature/Unit tests: comparison engine (added/removed/modified/unchanged/duplicates/missing ids/ignored columns/reordered columns/normalization) | Completed | C4 |
| F3 | Authorization tests (own vs. other user's comparisons; private files not public) | Completed | A8 |
| F4 | Export tests (classifications, old/new values, escaping) | Completed | C5 |
| F5 | Security checks (upload validation, private storage, ownership) | Completed | P7 |
| F6 | Loading / error / empty states across the app | Completed | E6 |
| F7 | README + sample CSV files + installation & test instructions | Completed | P8 |

### 2.3 Architectural Decisions Log

| ID | Decision | Rationale | Status |
| --- | --- | --- | --- |
| ADR-01 | Comparison logic lives in `app/Services/Changelith/` service classes, never in controllers | Keeps the core testable and independent of HTTP | Accepted |
| ADR-02 | Use native `fgetcsv`/`SplFileObject` for CSV parsing for the MVP (no `league/csv` yet) | Zero new dependencies; adequate for MVP limits. Revisit if encoding/edge cases prove painful | Accepted (revisit in P3) |
| ADR-03 | Match records by the chosen identifier with two keyed maps (O(n+m)), not nested loops | Correct + linear-time; matches the product spec | Accepted |
| ADR-04 | Synchronous comparison first; introduce Queues/Jobs only when real file sizes require it | Avoid premature complexity; keep the demo honest | Accepted |
| ADR-05 | Uploaded files stored on the private `local` disk (`storage/app/private`), access only via authorised controllers | Files are user data, never publicly served | Accepted |
| ADR-06 | Tailwind v4 CSS-first theming (`@theme` in `resources/css/app.css`) instead of a JS config | This is how Tailwind v4 works; no `tailwind.config.js` needed | Accepted |
| ADR-07 | Use Laravel Wayfinder generated helpers for typed routes (already installed) | Type-safe navigation; already wired into the build | Accepted |
| ADR-08 | Database is **MySQL**; the test suite stays on sqlite `:memory:` | Matches the brief and Herd's MySQL; in-memory sqlite keeps tests fast and isolated | Accepted (2026-12-29) |
| ADR-09 | Authentication is **hand-built** (Laravel session guard + Form Requests), not a starter kit | The blank Vue starter kit ships no auth; no Laravel 13-compatible kit was assumed; the code stays explicit and teachable | Accepted (2026-12-29) |
| ADR-10 | Inertia page components must be built before a page can be rendered — the Inertia Vite plugin registers each page as a manifest entry | `app.blade.php` preloads `resources/js/pages/{component}.vue`; HTTP tests fail with "Unable to locate file in Vite manifest" until `npm run build` has run | Accepted (2026-12-29) |
| ADR-11 | Login is rate limited to five failed attempts per email + IP | Slows brute-force attempts without locking accounts permanently | Accepted (2026-12-29) |
| ADR-12 | The wizard stages both uploads on the private `local` disk under `drafts/{uuid}` and keeps only a pointer in the session; a `comparisons` row is created only when the run succeeds | An abandoned wizard leaves no orphaned database rows, and the staged files live on the same private disk as finished comparisons (ADR-05) | Accepted (2026-12-29) |
| ADR-13 | Both the results screen and the CSV export rebuild a `ComparisonOutcome` from the stored `comparison_results` via `ComparisonOutcomeBuilder` | One code path serves a freshly-run comparison and one reopened later (or re-exported), so display and export can never disagree with what was persisted | Accepted (2026-12-29) |
| ADR-14 | The dashboard recent list and the history index share a single `Comparison::toListPayload()` shape, and the server flashes one-shot messages through a `flash` shared prop | Both list screens describe a comparison the same way, so they cannot drift; a single shared prop means any screen can show a post-action message without each controller repeating it | Accepted (2026-12-30) |
| ADR-15 | Below the `sm` breakpoint, data tables render as stacked cards rather than shrinking or horizontally scrolling a wide table | A narrow table either squashes unreadably or forces sideways scrolling; cards keep every value legible on a phone while the table stays for wider screens | Accepted (2026-12-30) |
| ADR-16 | The stored-comparison screens (history, results, delete, export) share one `ComparisonController`; the upload/configure/run wizard keeps its own controllers | `index`/`show`/`destroy`/`export` all act on an existing `Comparison` and share the outcome-builder and export service, so one controller removes repetition; the wizard is a separate, stateful flow with different collaborators (draft store, preview, runner) and un-resourceful actions | Accepted (2026-12-30) |
| ADR-17 | Comparisons run on the queue: `ComparisonRunner` splits into `start()` (request half — create the `pending` row and archive the uploads) and `execute()` (worker half — parse, compare, store, complete), owned by the `RunComparison` job. This revisits ADR-04 | The workload grows with file size, so it must not depend on the HTTP request lifetime; splitting the runner keeps the queue driver swappable and neither half knows how the other is triggered. The wizard's request still creates the row so the user is redirected to a real results URL | Accepted (2026-12-30) |
| ADR-18 | The results screen renders three states from `comparisons.status`: an in-progress panel for `pending`/`processing`, a failed banner carrying `failure_reason` for `failed`, and the summary + results for `completed`. Export returns `409` until the comparison is completed | A queued comparison has no results to show, so the screen must not render an empty results table (or a "0 records" summary) as if it had run; one status value drives every screen instead of inferring state from empty results | Accepted (2026-12-30) |
| ADR-19 | Failures are split by whether retrying could help: a `ComparisonException` (a configuration the files cannot satisfy) is recorded as `failed` inside the job, while a `CsvParseException` and unexpected errors bubble up so the queue retries (3 tries, back-off `[15, 60]` seconds) and `failed()` writes the final reason. A failed comparison can be re-queued from its results screen while its archived uploads are still on disk | Retrying a data problem burns three attempts to reach the same answer and delays the message the user needs, while retrying a transient read or worker failure is exactly what a queue is for. The retry reuses the stored uploads and configuration, so recovering from a failure costs one click instead of another upload | Accepted (2026-12-31) |
| ADR-20 | Progress is *reported*, never estimated: a `ComparisonPhase` (`comparing`, `storing`, `null` while preparing) names the current step, and `progress_current`/`progress_total` carry counts of rows actually read — the total being `old.rowCount() + new.rowCount()`, known before the work starts. The `ComparisonRunner` writes the row at most once per `PROGRESS_STEP = 500` rows (and always at the end of a phase), and clears all three columns once the run settles; the UI shows the plain status while the phase is `null` | A long run needs honest feedback, but a fabricated percentage or a database write per record would betray the "no hidden behaviour" stance. Counting rows as they are normalized makes the total real from the first report, throttling trades a little resolution for far fewer writes, and clearing on settle means "no progress shown" always means "not running" | Accepted (2026-12-31) |
| ADR-21 | Number and date normalization are widened *behind the existing toggles* — no new options are added. `normalize_numbers` now strips a currency symbol, reads both `1,234.50` and `1.234,50` grouping, and treats an accounting `(1,234.50)` as negative; `normalize_dates` reads dotted `Y.m.d`, a two-digit year as 20xx, and reduces a timestamp to the day it falls on. A value is still only rewritten when a rule *clearly recognises* it; anything ambiguous is returned as-is | Real exports mix symbols, European decimals, accounting negatives, dotted dates, two-digit years and timestamps. Adding UI options for each would burden the user; widening the existing rules keeps the toggle count at four and lets `"$1,000"` equal `1000` and `2024-01-02 13:45` equal `2024-01-02` with no extra clicks. The conservative "recognise or leave alone" stance is unchanged | Accepted (2026-12-31) |
| ADR-22 | Temporary-file cleanup removes only *abandoned* uploads: the daily `changelith:prune-drafts` command deletes `drafts/{uuid}` folders untouched for longer than `changelith.draft_retention_days` (default `7`, `CHANGELITH_DRAFT_RETENTION_DAYS`), taking each folder's last-modified time as its age. Finished comparisons keep their archived uploads; only folders a wizard never turned into a run are removed | Abandoned wizard drafts are the only files that accumulate without an owner — a run moves its files into the comparison's own folder, and deleting a comparison already removes theirs. Basing the age on the folder's mtime avoids adding a database column for data that has no row, and matches "untouched for N days". A multi-day default outlives any plausible session, so a draft still in use is never removed | Accepted (2026-12-31) |
| ADR-23 | A comparison can be handed off with a **read-only public link**: a nullable, unique `share_token` on the row, minted by the owner and revocable at any time. A public `/share/{token}` route (registered *outside* the `auth` group) resolves the token to the same summary, filters, paginated results and CSV export the owner sees, and an unknown or revoked token is a `404`; only the owner may create or revoke the link, and only a `completed` run can be shared. The shared payload is built by `ComparisonPresenter`, which both screens use | The owner may need to show results to someone without an account, but comparisons are otherwise private (ADR-05, A8). An unguessable token grants read-only access to exactly one comparison and nothing more, and can be withdrawn without deleting anything. Reusing one payload keeps the owner's view and the public view from drifting, and no new dependency is added (ADR-02). No expiry: the owner revokes instead, which keeps the schema to one column | Accepted (2026-12-31) |
| ADR-24 | The public share routes (G6) are **rate limited at 60 requests a minute per IP** (`throttle:60,1`), and the results page and the CSV download share one bucket. Nothing else changed: the owner's screens stay behind `auth`, and login keeps its own five-attempt limiter from `LoginRequest` | The share link is the app's only unauthenticated read surface, and its export rebuilds a whole CSV per request, so it is the one place an anonymous caller can consume real work. 60 a minute is far above what reading or paging through a comparison needs — even with the download sharing the bucket — while still bounding abuse. Keeping the value on the route group puts it next to the routes it protects; no other route needed a new limit | Accepted (2026-12-31) |
| ADR-25 | The public marketing site and the authenticated app are built from **one design system**: `MarketingLayout` and the modernized `AppLayout` both use the existing `@theme` tokens (ADR-06) and the same gradient logo, and the landing page's product preview is drawn in markup (`AppPreview`) rather than shipped as an image. The `/` route becomes `MarketingController` — it pitches guests and redirects a signed-in visitor to the dashboard — and, being a controller rather than a closure, it lets `php artisan route:cache` run | One product must not read as two, so binding both surfaces to the same palette makes them agree by construction rather than by review. A markup preview cannot drift from the shipped UI the way a screenshot can (the README already prefers real captures to mock-ups). Turning `/` into a controller is what finally allows route caching — an operational win at no behavioural cost | Accepted (2026-12-31) |
| ADR-26 | The whole interface is rebuilt around one explicit art direction — **"Editorial diff"** — replacing the token set and every page composition from ADR-25. The product's native language is the diff (rows, columns, values, marks), so the UI borrows the language of print: warm paper (`canvas`/`surface`/`sheet`/`sunken`), hairline rules instead of boxes and shadows, a serif (Instrument Serif) for display type, a monospace (JetBrains Mono) for anything that is data, and a sans (Instrument Sans) for prose — all three self-hosted through Vite so no font is fetched at runtime. The change colours keep their semantics, gain soft tints used only as marks, and are paired with the glyphs `+` `−` `~` `=`, which are the app's shorthand for added/removed/modified/unchanged. Each surface is composed for its own purpose rather than from a shared card grid: marketing leads with a real product preview, the dashboard leads with the comparison workflow and a ruled ledger, and the results table stays the centrepiece of its screen. `ComparisonSummary` replaces `ComparisonFilters` and `ComparisonSummaryCards`, and the three primitives nothing imported (`BaseModal`, `EmptyState`, `LoadingState`) are deleted | ADR-25 bound the two surfaces to one system but left them looking like a template — the same rounded cards, shadows, gradient logo and coloured statistic tiles on every page — which is exactly what reads as generated rather than designed. A comparison tool's genuine vocabulary *is* the printed diff, so adopting it makes every visual decision follow from the product instead of from fashion: a rule says "separate", a serif says "this is a heading", a monospace says "this is a value you can trust". Composing each page around its purpose is what keeps consistency from becoming repetition, and deleting what is unused is the same instinct applied to code. Nothing behind `auth`, no route and no schema changed, so the redesign is presentation-only | Accepted (2027-01-01) |

### 2.4 Completed Phases & Commit References

| Phase | Commit | Notes |
| --- | --- | --- |
| P0 – Repository & tracking docs | `3d9cceb` | Baseline Laravel 13 skeleton + `PROJECT_ROADMAP.md` / `CHANGELOG.md` |
| P2 – Authentication (part of backend foundation) | `f7013cf` | Register / login / logout / password reset, dashboard shell, 23 tests green |
| D1–D3 – Comparison data layer | `94b4dbb` | `Comparison` / `ComparisonResult` models, migrations, factories, cascade deletes, 32 tests green |
| C1–C2 – CSV parsing & normalization | `d08dc26` | `CsvParserService`, `CsvNormalizerService`, `ParsedCsv`, `NormalizationOptions`, 17 new tests |
| Auth route/import refactor | `981cd1f` | `routes/auth.php` controller-group form; auth pages use `@/` alias imports |
| Naming – DiffDeck → Changelith | `1067bbc` | Engine namespace, `APP_NAME`, docs and UI renamed; 49 tests green |
| C3–C4 – Comparison engine | `9abdbcb` | `ComparisonService`, `DifferenceClassifier`, result value objects, `ComparisonException`, 17 new tests |
| C5 – CSV export | `c1f5eda` | `ComparisonExportService` (RFC 4180), 7 new tests |
| C6 – Comparison edge cases | `b34c168` | `ComparisonEdgeCasesTest`, 10 new tests; no production change needed |
| C7 – Normalization options documented | `12042f1` | Per-option effects and rule order documented on `NormalizationOptions`; no behaviour change |
| P4 – Frontend foundation | `76a457a` | Types, UI primitives, `AppLayout`, dashboard; formatter for auth screens (`755aa46`) |
| P5 – Comparison workflow | `62b25b7` | Upload → preview → configure → run → results → export; `ComparisonPolicy`, session-staged drafts; 113 tests green |
| P6 – Export & history | `d61a298` | Dashboard overview (A6/A7), comparison history index, reopen, owner-only delete with file cleanup; 124 tests green |
| P7 – Quality & polish | `26a814f` | Export & security tests (F3–F5), mobile card layouts for the history and results tables (E8); 129 tests green |
| P8 – GitHub publication | `9b66c35` | README (features, stack, install & test, demo), `samples/` CSV pair, MIT `LICENSE`; demo verified to yield 1 added / 1 removed / 1 modified / 3 unchanged |
| Controller consolidation (ADR-16) | `b01a942` | `ComparisonIndex`/`Show`/`Destroy`/`Export` controllers merged into one `ComparisonController`; routes, policies and behaviour unchanged; 129 tests green |
| G1 – Queued comparison jobs (ADR-17, ADR-18) | `8dc4bd5` | `ComparisonStatus` enum, lifecycle migration (`compared_columns`, `failure_reason`, `status` default `pending`), `RunComparison` job, `ComparisonRunner::start()`/`execute()`, dispatch from the configure step, processing/failed UI, export `409` guard; 143 tests green |
| G2 – Retries, back-off & failure recovery (ADR-19) | `e7fae54` | `RunComparison` retries three times with back-off `[15, 60]`, splits permanent (`ComparisonException` → `failed` in the job) from transient (`CsvParseException`/unexpected → bubble up, `failed()` records the reason) failures, drops itself when its comparison was deleted, and offers owner-only re-queue from the results screen while the uploads remain; error flash shared with the layout; 149 tests green |
| G3 – Real progress tracking (ADR-20) | `5041ea2` | `ComparisonPhase` enum, progress migration (`progress_phase`/`progress_current`/`progress_total`), a progress callback threaded through `ComparisonService` (total = both files' row counts, known up front), throttled writes in `ComparisonRunner` every 500 rows and cleared once a run settles, results screen shows the real count and auto-polls while a run is in flight; 155 tests green |
| G4 – Advanced normalization (ADR-21) | `9b15f7e` | `CsvNormalizerService` widened behind the existing `normalize_numbers`/`normalize_dates` toggles (no new options): currency symbols, both grouping conventions, accounting negatives, dotted dates, two-digit years, timestamps reduced to their day; encoding detection was already satisfied by `CsvParserService::detectEncoding()` from C1–C2, so it needed no change; 157 tests green |
| G5 – Scheduled draft cleanup (ADR-22) | `a87fc42` | `changelith:prune-drafts` command + `ComparisonDraftStore::pruneAbandoned()`, the `changelith.draft_retention_days` config (`CHANGELITH_DRAFT_RETENTION_DAYS`, default 7), scheduled daily; removes only abandoned `drafts/{uuid}` folders, never a finished comparison's archived uploads; 161 tests green |
| G6 – Shareable read-only links (ADR-23) | `01843a4` | a nullable, unique `share_token` on `comparisons`; owner-only `share`/`unshare` actions and a `ComparisonPolicy::share` ability (only a `completed` run can be shared); a public, unauthenticated `/share/{token}` results page and CSV download that `404`s on an unknown or revoked token; the shared summary/columns/results payload extracted into `ComparisonPresenter` so the owner and public screens cannot drift; a share panel on the results screen and a standalone `Comparisons/Shared` page; 14 new tests, 175 green |
| H1–H2 – Hardening & ops pass (ADR-24) | `1145284` | `throttle:60,1` on the public share route group (page and CSV download share one bucket), with a rate-limit test; README gains a `## Deployment` section (build, migrate, cache, supervised `queue:work`, `schedule:run` cron, private-uploads note); 176 tests green |
| U1–U2 – Public marketing site & modernized dashboard (ADR-25) | `7ccea80` | `MarketingController` serves a public landing page at `/` (`MarketingLayout` + `Marketing/Home` + a markup-only `AppPreview`); `AppLayout` rebuilt with icon nav, a user-menu popover and a sticky blurred header; `Dashboard` rebuilt with a greeting, four KPI cards and a change-type breakdown; `Welcome.vue` removed; `/` is now a closure-free controller, so `route:cache` works; 176 tests green |
| U3 – "Editorial diff" redesign of every surface (ADR-26) | `2fd6d96` | `resources/css/app.css` re-cut as one art direction (warm paper + hairline rules + serif/mono type, three families self-hosted through Vite); every page recomposed around its own purpose — marketing led by a product preview, dashboard by the comparison workflow, results by the table and its marks; `ComparisonSummary` replaces `ComparisonFilters` + `ComparisonSummaryCards`; the unimported `BaseModal`/`EmptyState`/`LoadingState` deleted; no backend, route or schema change; 176 tests green |

---

## 3. PHASE TWO: ADVANCED FEATURES

The MVP must ship before anything here starts. Items below are derived from the project brief (they were explicitly described as "later" or "when required"); priorities are provisional until confirmed.

| ID | Feature | Purpose | Prerequisites | Priority | Status |
| --- | --- | --- | --- | --- | --- |
| G1 | Queued comparison jobs (Laravel Jobs + queue worker) | Handle large files without HTTP timeouts | MVP (P5), queue config | High | Completed (`8dc4bd5`) |
| G2 | Processing statuses & failure handling (`pending/processing/completed/failed`, retries) | Users can see and recover from long/failed runs | G1, D1 | High | Completed (`e7fae54`) |
| G3 | Real progress tracking (job progress, no fake percentages) | Honest feedback for long comparisons | G1, G2 | Medium | Completed (`5041ea2`) |
| G4 | Advanced normalization (date formats, numeric representations, encoding detection) | Compare real-world dirty data correctly | MVP engine (P3) | Medium | Completed (`9b15f7e`) |
| G5 | Temporary file cleanup (scheduled) | Reclaim storage for old uploads/exports | P6, scheduler | Medium | Completed (`a87fc42`) |
| G6 | Comparison report sharing / additional export targets | Let users hand off results beyond CSV | P6, ADR review | Low | Completed (`01843a4`) |

> G1–G5 map directly to §8 (Performance & file handling) and §4 (edge cases) of the brief. G6 was a placeholder; its scope was confirmed as a shareable read-only link, with the "additional export targets" reading (Excel/PDF) deliberately left out to keep the no-new-dependency stance (ADR-02). With G6 complete, Phase Two's G1–G6 are all done.

### 3.1 Hardening & Operations

Verified gaps found after Phase Two closed — security and operability only, no new features.

| ID | Item | Purpose | ADR | Status |
| --- | --- | --- | --- | --- |
| H1 | Rate limit the public share routes | Bound anonymous use of the app's only unauthenticated read surface — the `/share/{token}` results page and its CSV download | ADR-24 | Completed (`1145284`) |
| H2 | Production deployment documentation | Record how the app runs in production: build, migrate, cache, a supervised queue worker and the scheduler that drives `changelith:prune-drafts` | — | Completed (`1145284`) |

> Both items are self-contained and change nothing a user otherwise sees: H1 adds `throttle:60,1` to the share route group, H2 only documents the deployment steps in the README's new `## Deployment` section. With them complete, no backlog item remains.

### 3.2 Presentation & User Experience

Presentation passes over the surfaces a visitor and a signed-in user meet, requested by the maintainer: first a public face for the product (U1–U2), then a full redesign of how every surface looks (U3).

| ID | Item | Purpose | ADR | Status |
| --- | --- | --- | --- | --- |
| U1 | Public marketing site | Give the product a public face: a landing page that explains what Changelith does before anyone signs up | ADR-25 | Completed (`7ccea80`) |
| U2 | Modernized dashboard & app shell | Bring the authenticated surfaces up to the same standard as the engine, on the existing design tokens | ADR-25 | Completed (`7ccea80`) |
| U3 | "Editorial diff" redesign | Replace the templated, card-heavy look with a deliberate art direction — print language, per-page composition, no decorative pattern left unjustified | ADR-26 | Completed (`2fd6d96`) |

> U1–U2 gave the product a public face on the original design system; U3 then replaced that system outright, because the maintainer judged the result generic and asked for the visual experience to be rethought from the ground up rather than restyled (ADR-26). All three are presentation-only: the engine, the schema, the routes and everything behind `auth` are untouched, and the behaviour a test covers is unchanged. With them complete, no backlog item remains.

---

## 4. DEVELOPMENT PROGRESS LOG

Newest entries on top. Each entry: date · milestone · what changed · decisions · verification · commit · next task.

### 2027-01-01 — U3: "Editorial diff" — a full redesign of every surface (ADR-26)

- **Why:** the U1–U2 pass gave the product a public face but left it looking like a template — the same rounded card, drop shadow, gradient logo and coloured statistic tile appeared on every page, so the marketing site, the dashboard and the results screen were indistinguishable from any other SaaS shell. The maintainer judged the result **generic, predictable and AI-generated** and asked for the visual experience to be rethought from the ground up as an art-directed product from a designer, not restyled. Everything that worked — routes, auth, the wizard, the comparison engine, the schema, the share link — had to keep working.
- **Did:**
  - **Art direction (ADR-26):** `resources/css/app.css` re-cut around one direction. The product's native language is the diff, so the UI borrows the language of print: warm paper (`canvas`, `surface`, `sheet`, `sunken`), hairline `line`/`line-strong` rules instead of containers and shadows, and the change colours kept semantic but paired with the glyphs `+` `−` `~` `=` and soft tints used only as marks. Three type families — Instrument Sans for prose, Instrument Serif for display, JetBrains Mono for every value, count and identifier — are self-hosted through Vite (`bunny()` in `vite.config.ts`), so nothing is fetched at runtime, and two small helpers (`.eyebrow`, `.display`) carry the recurring label and headline treatments.
  - **Shell:** `AppLayout` reduced to a ruled two-item nav with an ink mark on the active item, a serif wordmark, the primary **New comparison** action in the header and flash messages as rule-marked notes — the drawer, popover and shadowing were lightened rather than decorated. `AuthLayout` is a split editorial composition: a serif statement in a `bg-sheet` aside beside a plain form column.
  - **Dashboard:** no longer a KPI-card grid. It opens with a greeting, then teaches the workflow to a first-time user, then shows four figures as a ruled ledger (`border-y` with `sm:divide-x`) and pairs the recent comparisons with a change-composition panel built from real match-rate data.
  - **Results (the core):** `ComparisonSummary` — one component now shared by the owner's screen, the public share page and the dashboard's vocabulary — carries a 1.5px composition ribbon and four `aria-pressed` mark filters instead of coloured stat cards; the table keeps its marks, mono identifiers, dimmed unchanged rows and per-row detail, with ruled mobile rows below `sm`.
  - **Wizard & index:** upload and configure are composed on a 12-column grid with an arrow between the drop zones and passthrough column-ratio rails; every page heading became a real `<h1>` (four pages had none).
  - **Marketing:** rewritten as an editorial composition — an asymmetric hero (5/7) led by a real product preview and captioned in mono rather than a centred heading over a floating screenshot; a ruled steps band with mono `01/02/03` figures; features as a ruled `<dl>` rather than a six-up card grid; the four change types promoted to the page's dominant full-width band; privacy as numbered ruled items (its decorative blob and rounded panel removed); an FAQ of `<details>` under a ruled band header; a left-aligned closing CTA. `AppPreview` was redrawn as a believable product window — title bar, composition ribbon, tally grid, mono record table — with no rounded chrome or drop shadow.
  - **Removed:** `ComparisonFilters` and `ComparisonSummaryCards` (superseded by `ComparisonSummary`), plus the three UI primitives nothing imported — `BaseModal`, `EmptyState`, `LoadingState`. Dead code left the "what would a designer remove?" question open, so a project-wide grep settled it.
  - **Review pass (the brief's §9):** every page was re-read for repetitive layouts, decoration without purpose, hierarchy, spacing and unfinished areas. It caught a document-title bug (a page `<Head>` declared above a layout is overwritten by the layout's own, since Inertia keeps the last-mounted provider — the fix records the rule in a comment), normalised the missing `<h1>`s, and removed a repeated 4/8 left-rail silhouette that three consecutive sections had fallen into.
- **Decisions:** ADR-26 — one art direction for the whole product, built from the domain's own vocabulary (rows, columns, marks) rather than a component library's; each surface composed for its purpose; consistency in the foundations (tokens, type, rules, controls) but not in the layout; deletion of what is neither used nor needed.
- **Verification:** `php artisan test` → **176 passed (870 assertions)** · `vendor/bin/pint --test` clean (109 files) · `vendor/bin/phpstan analyse --memory-limit=1G` → no errors · `npm run types:check` clean · `npm run check` clean (39 files formatted, 33 linted) · `npm run build` succeeded (635 modules; 201.00 kB app JS / 59.35 kB CSS, all three font families emitted as woff + woff2). No test needed changing, which is the evidence that the redesign is presentation-only.
- **Commit:** `2fd6d96`
- **Next task:** No backlog item remains — Phase Two (G1–G6), the H1–H2 hardening pass and the U1–U3 presentation work are all complete. Further work (including the optional `fontaine` font-fallback package that would silence the remaining build warning) needs to be agreed with the maintainer before it starts.

### 2026-12-31 — U1–U2: Public marketing site & modernized dashboard (ADR-25)

- **Why:** the product had no public face — `/` sent every visitor straight to the login screen — and the authenticated shell (a sidebar, a header and a bare empty state) lagged behind the quality of the engine underneath it. The maintainer asked for a public marketing site and a modernized dashboard, working on presentation and UX rather than the engine.
- **Did:**
  - **Public marketing site (U1, ADR-25):** a new `MarketingController` serves `/` to guests and renders `Marketing/Home` inside a new `MarketingLayout` — a sticky nav with a mobile menu, a hero carrying a markup-only `AppPreview`, how-it-works steps, a feature grid, the four change types, a privacy panel, an FAQ and closing CTAs. A signed-in visitor is redirected straight to their dashboard. Because `/` is now a controller rather than a closure, `php artisan route:cache` works for the first time.
  - **Modernized shell (U2):** `AppLayout` was rebuilt — a wider sidebar whose logo links to the dashboard, icon-decorated nav items, a sidebar footer that opens a user menu (name, email and a log-out action, closed by clicking outside), a sticky blurred header with a primary **New comparison** button, and flash messages rendered as rounded toasts with a matching icon.
  - **Modernized dashboard (U2):** `Dashboard` now opens with a greeting and CTAs, then four KPI cards (comparisons run, records compared, changes detected, records unchanged), a change-type breakdown bar with a legend and a match-rate figure, and a richer empty state. The recent-comparisons table is unchanged.
  - **Cleanup & docs:** `resources/js/pages/Welcome.vue` (the unrouted starter page) deleted; the README's Features, Screenshots, walkthrough and project-structure sections updated for the new flow; the Deployment caching step now includes `route:cache`.
  - **Tests:** `tests/Feature/ExampleTest.php` now proves guests get the landing page (`Marketing/Home`) and a signed-in visitor hitting `/` is redirected to the dashboard.
- **Decisions:** ADR-25 — public and app surfaces share one design system (the `@theme` tokens and the gradient logo), the landing preview is drawn in markup rather than shipped as an image, and `/` becomes a controller (which also unblocks route caching).
- **Verification:** `php artisan test` → **176 passed (870 assertions)** · `vendor/bin/pint --test` clean (109 files) · `vendor/bin/phpstan analyse --memory-limit=1G` → no errors · `npm run types:check` clean · `npm run check` clean (40 files) · `npm run build` succeeded.
- **Commit:** `7ccea80`
- **Next task:** No backlog item remains — Phase Two (G1–G6), the H1–H2 hardening pass and this U1–U2 presentation pass are all complete. Further work needs to be agreed with the maintainer before it starts.

### 2026-12-31 — H1–H2: Hardening & ops pass (rate-limited share routes & deployment docs)

- **Why:** with Phase Two's G1–G6 all complete, a review of the shipped code found two real gaps rather than a new feature to build: the public `/share/{token}` route carried no rate limit, and the README had no production deployment guidance. Both were confirmed against the code before any change was made.
- **Did:**
  - **H1 — rate limit (ADR-24):** the public share group (`/share/{token}` and `/share/{token}/export`) now carries `throttle:60,1` — 60 requests a minute per IP, shared between the results page and the CSV download it offers. It is the app's only unauthenticated read surface and its export rebuilds a whole CSV per request, so it is the one place an anonymous caller can consume real work. The owner's screens stay behind `auth` and login keeps its own five-attempt limiter, so nothing else changed.
  - **H2 — deployment docs:** the README gained a `## Deployment` section — production install and build, `.env`, `migrate --force`, `config:cache`/`view:cache` (with a note that route caching is deliberately skipped, since the `/` route is a closure), a supervisor program for `queue:work` (the worker that runs `RunComparison`, with `queue:restart` after deploys), the `schedule:run` cron entry that drives `changelith:prune-drafts`, and a note that uploads and results stay on the private disk.
  - **Tests:** one new test in `tests/Feature/Comparisons/ComparisonSharingTest.php` proves the limit — the 61st request to a share page is a `429`, and the export shares the same bucket.
- **Decisions:** ADR-24 — 60 requests a minute per IP on the share route group, the results page and the CSV download sharing one bucket. Kept on the route group so the value lives next to the routes it protects; no other route needed a new limit.
- **Verification:** `php artisan test` → **176 passed (864 assertions)** · `vendor/bin/pint --test` clean (108 files) · `vendor/bin/phpstan analyse --memory-limit=1G` → no errors · `npm run types:check` clean · `npm run check` clean (38 files).
- **Commit:** `1145284`
- **Next task:** No backlog item remains — Phase Two's G1–G6 and the H1–H2 hardening pass are all complete. Any further work needs to be agreed with the maintainer before it starts.

### 2026-12-31 — G6: Shareable read-only links

- **Scope confirmed first:** the G6 title ("report sharing / additional export targets") was only ever a placeholder, so its scope was agreed before any code: share a comparison's results through a read-only public link, minted and revocable by the owner and valid until revoked (no expiry). The "additional export targets" reading (Excel/PDF) stays out of scope, in keeping with ADR-02's no-new-dependency stance.
- **Did:**
  - **Schema (ADR-23):** a nullable, unique `share_token` string(64) on `comparisons`. `null` means private; a token lets anyone holding it read the stored results without an account.
  - **Owner actions:** `ComparisonController::share()` mints a 48-character random token (once — asking again returns the same link) and `unshare()` clears it, both gated by a new owner-only `share` ability on `ComparisonPolicy`; only a `completed` run can be shared (`409` otherwise). The results screen gained a `ComparisonSharePanel` with Create / Copy / Revoke.
  - **Public read-only view:** `SharedComparisonController` (`/share/{token}` and `/share/{token}/export`, registered outside the `auth` group) resolves the token or `404`s. It renders the standalone `Comparisons/Shared` page — the same summary cards, filters, paginated results and CSV download — with no sidebar, no retry and no delete.
  - **One payload, two screens:** the summary/columns/filtered-results shape both screens render moved into `App\Services\Changelith\ComparisonPresenter`, so the owner's private view and the public share cannot drift; owner-only run state (`failure_reason`, progress, the token) is layered on by the owner's controller and never sent to a public visitor.
  - **Tests:** `tests/Feature/Comparisons/ComparisonSharingTest.php` (14 tests) — creation and idempotent re-creation, refusal for an unfinished or another user's comparison, revocation, guest access to the page and CSV (including filters/search), and the `404` for unknown or revoked tokens.
- **Decisions:** ADR-23 — a nullable unique `share_token`, owner-minted and revocable, granting read-only access to exactly one comparison through an unguessable URL and nothing more. No expiry (the owner revokes instead), which keeps the schema to one column and the mental model to "the link works until you turn it off". The shared payload is served by one `ComparisonPresenter` rather than duplicating the results shape in a second controller.
- **Verification:** `php artisan test` → **175 passed (802 assertions)** · `vendor/bin/pint --test` clean (108 files) · `vendor/bin/phpstan analyse --memory-limit=1G` → no errors · `npm run types:check` clean · `npm run check` clean (38 files) · `npm run build` succeeds and registers the new `Shared` page in the Vite manifest.
- **Commit:** `01843a4`
- **Next task:** Phase Two's G1–G6 are all complete. The next task is to confirm any further scope with the maintainer before starting it — no G7 is defined.

### 2026-12-31 — G5: Scheduled cleanup of abandoned drafts

- **Did:**
  - **What is cleaned (ADR-22):** only the `drafts/{uuid}` folders an upload wizard left behind. A run moves its files into the comparison's own folder and a deleted comparison removes its own, so an abandoned wizard is the only upload that accumulates without an owner.
  - **The command:** `App\Console\Commands\PruneComparisonDrafts` (`changelith:prune-drafts`) reports how many folders it removed. The work sits in `ComparisonDraftStore::pruneAbandoned()`, which lists `drafts/` on the private disk and deletes each folder whose last-modified time is older than the retention window.
  - **The window:** `changelith.draft_retention_days` (env `CHANGELITH_DRAFT_RETENTION_DAYS`, default `7`). Age is the folder's mtime, so no database column is needed for data that has no row.
  - **The schedule:** `Schedule::command('changelith:prune-drafts')->daily()` in `routes/console.php` (visible via `php artisan schedule:list` → `0 0 * * *`).
  - **Tests:** `tests/Feature/Console/PruneComparisonDraftsTest.php` covers pruning a back-dated folder while keeping a recent one, honouring a custom retention window, reporting the count, and doing nothing when `drafts/` is empty.
- **Decisions:** ADR-22 — clean up only abandoned drafts, judged by folder mtime against a configurable multi-day window, on a daily schedule; finished comparisons and their archived uploads are never touched. This deliberately stops short of the G5 title's broader "old uploads/exports" reading: those files are owned by a comparison and already follow its lifecycle, so only the ownerless drafts needed a janitor.
- **Verification:** `php artisan test` → **161 passed (721 assertions)** · `vendor/bin/pint --test` clean (104 files) · `vendor/bin/phpstan analyse --memory-limit=1G` → no errors · `npm run types:check` clean · `npm run check` clean (36 files) · `php artisan schedule:list` shows the daily entry. The change is backend-only, so the frontend build is unaffected.
- **Commit:** `a87fc42`
- **Next task:** G6 — comparison report sharing / additional export targets (Low priority; a placeholder until its scope is confirmed). With G5 done, Phase Two's G1–G5 are all complete.

### 2026-12-31 — G4: Advanced normalization for real-world dirty data

- **Did:**
  - **Numbers (behind `normalize_numbers`):** `CsvNormalizerService::normalizeNumber()` now strips a leading or trailing currency symbol (`$ € £ ¥`) via `stripCurrency()`, reads both grouping conventions through `unformatNumber()` (US `1,234.50` and European `1.234,50`, plus a bare decimal comma like `1234,50`), and treats an accounting negative `(1,234.50)` as `-1234.5`. A value is only rewritten when the result is numeric and finite, so `not a number` passes through untouched.
  - **Dates (behind `normalize_dates`):** `normalizeDate()` gained `.`-separated dates, a two-digit year read as 20xx (`02/01/24` → `2024-01-02`), and a timestamp reduced to the day it falls on (`2024-01-02 13:45:00` and `2024-01-02T13:45:00Z` → `2024-01-02`). The candidate readings live in `dateCandidates()`: year-first is taken as-is, otherwise day-first before month-first, and a value only becomes an ISO date when `checkdate()` accepts one of the readings.
  - **No new options:** the configure screen is unchanged — the same four toggles drive the wider behaviour, so nothing new for the user to learn.
  - **Docs:** `NormalizationOptions`'s class table and per-property docblocks were updated to describe the widened effect (the C7 documentation rule).
  - **Tests:** two cases added to `tests/Unit/Services/CsvNormalizerServiceTest.php` — currencies, both groupings and accounting negatives on the number side, and dotted dates, two-digit years and timestamps on the date side.
- **Decisions:** ADR-21 — widen the existing rules rather than add a toggle per shape; keep the "recognise or leave alone" stance so a value the rules do not clearly understand is never rewritten. Encoding detection (the third strand of the G4 title) was already handled by `CsvParserService::detectEncoding()` (UTF-8 → Windows-1252 → ISO-8859-1) since C1–C2, so it needed no change.
- **Verification:** `php artisan test` → **157 passed (712 assertions)** · `vendor/bin/pint --test` clean (102 files) · `vendor/bin/phpstan analyse --memory-limit=1G` → no errors · `npm run types:check` clean · `npm run check` clean (36 files). The change is backend-only, so the frontend build is unaffected.
- **Commit:** `9b15f7e`
- **Next task:** G5 — scheduled temporary file cleanup (reclaim storage for old uploads/exports). G6 (report sharing) remains a Low-priority placeholder.

### 2026-12-31 — G3: Real progress tracking for queued comparisons

- **Did:**
  - **A step, not a guess (ADR-20):** added the `App\Enums\ComparisonPhase` enum (`comparing`, `storing`) and a migration adding `progress_phase` (nullable string), `progress_current` and `progress_total` (unsigned integers, default `0`) to `comparisons`. A `null` phase means the run has not started counting yet, so the screen shows the plain status rather than a made-up number.
  - **Real counts (engine):** `ComparisonService::compare()` now takes an optional `(callable(int,int): void) $onProgress`. The total is `old.rowCount() + new.rowCount()`, known before the loops run, and `keyedRows()` reports one row as it reads it — before any identifier can be rejected — so the count matches the rows actually read and the final report always equals the total.
  - **Throttled writes (runner):** `ComparisonRunner::reportProgress()` records the phase and counts only every `PROGRESS_STEP = 500` rows (and always on the last row of a phase); `execute()` reports `Comparing` during the match and `storeResults()` reports `Storing` as chunks are inserted, then `execute()` clears all three columns when it marks the run `completed`. `requeue()` and `RunComparison::markFailed()` clear them too, so a settled run never leaves stale progress behind.
  - **Honest UI:** the results screen receives `progress_phase`/`progress_current`/`progress_total`; `Show.vue` derives `percent` only from those real counts, renders a `role="progressbar"` bar with an `aria-valuenow`/`valuemin`/`valuemax` while a phase is known, and falls back to the plain "in progress" message while the phase is `null`. It polls every two seconds **only** while the comparison is `pending`/`processing`, and stops when it settles or the component unmounts.
  - **Tests:** `tests/Unit/ComparisonPhaseTest.php` (the enum's cases round-trip), `tests/Unit/Services/ComparisonProgressTest.php` (every row of both files is reported once, the total is correct from the first report, and a row is still counted before its identifier throws), plus show-screen cases for an in-progress run's counts and a settled run reporting none, and progress-clearing asserted after a worker completes.
- **Decisions:** ADR-20 — report progress from real row counts, never estimate; write at most once per 500 rows and clear once the run settles, so "no progress shown" always means "not running". Existing lifecycle/export/retry behaviour is untouched: the extra writes only add `updated` events, so `ComparisonLifecycleTest`'s status-watcher now records only actual status changes.
- **Verification:** `php artisan test` → **155 passed (700 assertions)** · `npm run types:check` clean · `npm run build` clean · `vendor/bin/pint --test` clean (102 files) · `vendor/bin/phpstan analyse --memory-limit=1G` → no errors · `npm run check` clean (36 files).
- **Commit:** `5041ea2`
- **Next task:** G4 — advanced normalization (date formats, numeric representations, encoding detection), or G5 (scheduled temporary file cleanup) — whichever is confirmed next.

### 2026-12-31 — G2: Retries, back-off and failure recovery

- **Did:**
  - **Retry policy:** `RunComparison` now takes `$tries = 3` and a `$backoff = [15, 60]` (seconds before the second and third attempt), so a transient failure is retried instead of dying on the first attempt.
  - **Permanent vs. transient (ADR-19):** `handle()` catches a `ComparisonException` — a configuration the files can never satisfy, such as a missing/empty/repeated identifier — and turns it straight into a `failed` row, because re-running it would reach the same answer. A `CsvParseException` and any unexpected error are left to bubble up so the queue retries them; the `failed()` hook writes a readable reason once the attempts are gone. A comparison deleted while its job waited is dropped (`$deleteWhenMissingModels`) rather than recorded as a failure.
  - **Recovery from the UI:** a `failed` comparison can be re-queued from its results screen. `ComparisonRunner::requeue()` clears any half-written results and returns the row to `pending`, and the `retry` action on `ComparisonController` re-dispatches the job — but only while both archived uploads are still on disk (`ComparisonRunner::uploadsExist()`), otherwise the user is told to upload the files again. `Show.vue` gained a "Try again" button and the layout now renders a shared `flash.error`.
  - **Tests:** `tests/Feature/Comparisons/ComparisonRetryTest.php` covers the retry route (owner-only, refusal when the uploads are gone, results cleared and `pending` re-dispatched) and `ComparisonLifecycleTest` was extended for the permanent/transient split and the `failed()` reason.
- **Decisions:** ADR-19 — split failures by whether retrying could help, so a data problem fails fast with the message the user needs while a transient read or worker failure is retried. The retry reuses the stored uploads and configuration, so recovering costs one click rather than a fresh upload. `$tries`/`$backoff` live on the job so the policy is visible in one place.
- **Verification:** `php artisan test` → **149 passed (661 assertions)** · `npm run types:check` clean · `npm run build` clean · `vendor/bin/pint --test` clean · `vendor/bin/phpstan analyse --memory-limit=1G` → no errors.
- **Commit:** `e7fae54`
- **Next task:** G3 — real progress tracking (job progress, no fake percentages).

### 2026-12-31 — G1: Queued comparison jobs with a status lifecycle

- **Did:**
  - **Status lifecycle (G1 + the statuses half of G2):** added the `App\Enums\ComparisonStatus` enum (`pending`, `processing`, `completed`, `failed`, with `label()` and `isInProgress()`), a migration adding `compared_columns` and `failure_reason` and flipping `status`'s default from `completed` to `pending`, and the matching model cast, `@property` types, `#[Fillable]` entries and `toListPayload()` field.
  - **Request half:** `ComparisonRunner::start()` now creates the `pending` comparison row, records the chosen `compared_columns` and the normalization options, archives both uploads under `comparisons/{id}` and forgets the draft. `ComparisonConfigureController::store()` calls it and dispatches `RunComparison`, then redirects to the results URL as before.
  - **Worker half:** `ComparisonRunner::execute()` parses the archived files, compares them, inserts the results in chunks and marks the row `completed` with its totals (or clears `failure_reason` on a re-run).
  - **The job:** `app/Jobs/RunComparison.php` sets `processing`, calls `execute()`, turns a `ComparisonException`/`CsvParseException` into a `failed` row carrying the message, and adds a `failed()` hook for a generic reason when attempts are exhausted. `$tries = 1` — retries are G2.
  - **Screens (ADR-18):** the results screen renders an in-progress panel (with a manual Refresh) for `pending`/`processing`, a failed banner carrying `failure_reason` for `failed`, and the summary/filters/results only for `completed`; the export button and the export route are gated on `completed` (the route returns `409`). The history/dashboard table gained a `ComparisonStatusBadge` that flags anything that is not `completed`, and shows a dash instead of `+0 −0 ~0` for a row that has not run.
- **Decisions:** ADR-17 (queue the comparison, revisit ADR-04) and ADR-18 (one status value drives the screens). The request still creates the row so the user lands on a real results URL, and the identifier rules stay in `ValidIdentifierColumn` — they already run in `RunComparisonRequest` before the controller, so they remain synchronous and their tests were untouched. Honest caveat recorded: `ValidIdentifierColumn` parses both files on the request path, so a queued run parses each file twice (once to validate, once in the worker). No queue infrastructure work was needed: `jobs` already exists, the default connection is `database`, and `composer dev` already runs `php artisan queue:listen`.
- **Verification:** `php artisan test` → **143 passed (644 assertions)** · `npm run types:check` clean · `npm run build` clean · `vendor/bin/pint --test` clean (97 files) · `vendor/bin/phpstan analyse --memory-limit=1G` → no errors · `npm run check` clean. New tests: `tests/Feature/Comparisons/ComparisonLifecycleTest.php` (dispatch + pending, `processing → completed` transition, worker completion, failure on an unreadable upload, the `failed()` hook, deleting a queued row), `tests/Unit/ComparisonStatusTest.php`, plus export `409` and show-screen status/failure cases and a model lifecycle-columns case. The existing identifier-validation tests passed unchanged.
- **Commit:** `8dc4bd5`
- **Next task:** the rest of G2 (retries and back-off, `attempts`/`failed_jobs` handling) or G3 (real progress tracking) — whichever is confirmed next.

### 2026-12-30 — Refactor: one `ComparisonController` for the stored-comparison screens

- **Did:** merged `ComparisonIndexController`, `ComparisonShowController`, `ComparisonDestroyController` and `ComparisonExportController` into a single `app/Http/Controllers/Comparisons/ComparisonController.php` with `index`, `show`, `destroy` and `export`. `routes/web.php` now uses a `Route::controller(ComparisonController::class)->group(...)` block. Route names, the `Gate::authorize('view'|'delete')` checks, pagination (10 / 25), the change-type + search filters and the streamed CSV response are all unchanged. The upload/configure/run wizard keeps its own controllers.
- **Decisions:** ADR-16. The wizard stays separate — it is a stateful flow with different collaborators — while the four consolidated actions all act on an existing `Comparison` and share `ComparisonOutcomeBuilder` + `ComparisonExportService`. In the merged class `Inertia\Response` and `Illuminate\Http\Response` are aliased so the page and CSV actions can coexist.
- **Verification:** `php artisan test` → **129 passed (562 assertions)** · `vendor/bin/pint` clean (92 files) · `vendor/bin/phpstan analyse` no errors. No front-end change, so `npm run check` / build were not re-run.
- **Commit:** `b01a942`
- **Next task:** unchanged — the MVP is complete; Phase Two (§3) when required.

### 2026-12-30 — P8: GitHub publication (README, samples, demo plan)

- **Did:**
  - **README (F7):** added `README.md` — what Changelith is, the feature list, the tech stack, requirements (PHP 8.3+, Composer, Node 22+, MySQL), and a getting-started built around `composer setup` (install + `.env` + key + migrate + npm install + build) and `composer dev` (PHP server + queue listener + Vite). Documented the quality gates (`php artisan test`, `composer test`, `composer ci:check`, `npm run check` / `types:check` / `build`), the responsive/ADR-10 notes, the project structure, and links to the roadmap and changelog.
  - **Sample CSV pair (F7):** added `samples/customers-old.csv` and `samples/customers-new.csv` — two small snapshots tuned so a single run exercises every outcome. Verified by driving the real engine (parse → `ComparisonService::compare`): `1 added · 1 removed · 1 modified · 3 unchanged` (record 1 unchanged only because the number and date rules are on, record 2 modified on `name` + `plan`, 5 removed, 6 added).
  - **Demo plan:** a step-by-step walkthrough in the README (register → upload → preview → configure → run → results → export → history/delete) with a table explaining what each sample record demonstrates, including that turning the number/date rules off flips record 1 to *modified*.
  - **Screenshots:** documented how to capture them in a README "Screenshots" section rather than committing mock-ups — real captures are the honest option, and the app should look like its screenshots.
  - **License:** added an MIT `LICENSE` (matching the `composer.json` declaration) so the README's licence link resolves and the repository is publishable.
- **Decisions:** no image files are committed; the Screenshots section explains how to produce real ones. The sample pair is deliberately tuned so normalization visibly matters. `README.md` is **not** added to the formatter's ignore list, so it is kept oxfmt-clean like the rest of the front end (`CHANGELOG.md` and `PROJECT_ROADMAP.md` stay excluded).
- **Verification:** demo re-run through `ComparisonService` on the sample files → `1 added · 1 removed · 1 modified · 3 unchanged` · `npm run check` clean (35 files). No PHP or TypeScript changed, so the test suite is unchanged from P7 (**129 tests**).
- **Commit:** `9b66c35`
- **Next task:** the MVP (P0–P8) is complete and the repository is publishable. Phase Two (§3: G1 queued jobs, G2 processing statuses, G3 real progress, G4 advanced normalization, G5 cleanup) begins when required.

### 2026-12-30 — P7: Quality & polish (responsive, states, tests, security, docs)

- **Did:**
  - **Tests & security (F3–F5):** added `ComparisonExportTest` (guest redirected; the owner downloads a `text/csv` attachment with the expected header row, body and slugged filename; another user is forbidden) and `ComparisonSecurityTest` (uploads and archived comparison files live only on the private `local` disk and are absent from the public disk). F1/F2/F4 were already satisfied by the existing parsing, engine and export unit tests, so those backlog rows are now marked complete.
  - **Responsive (E8):** `ComparisonTable` (dashboard + history) and `ComparisonResultsTable` (results screen) now render as stacked cards below the `sm` breakpoint and as a table at `sm` and above, so a phone never has to shrink or sideways-scroll a wide table (ADR-15). The results table's empty state is shown for both breakpoints.
  - **States (F6):** audited the wizard and results screens — the upload/configure steps already surface validation errors, submitting and empty states, so no code change was required there.
  - **Scope note:** the `Comparisons/Processing` page is a Phase Two concern (queued jobs, G1–G3) and a `Settings` page is outside the MVP, so E6 is scoped to the pages the MVP actually needs and marked complete.
- **Decisions:** ADR-15 — mobile card layouts instead of shrunken tables.
- **Verification:** `php artisan test` → **129 passed, 562 assertions** · `npm run types:check` clean · `npm run build` succeeds · `vendor/bin/pint --test` clean (95 files) · `vendor/bin/phpstan analyse --memory-limit=1G` → no errors · `npm run check` clean (34 files).
- **Commit:** `26a814f`
- **Next task:** P8 — GitHub publication: README (features, stack, install & test instructions), sample CSV pair, screenshots and a demo script; then F7 (README + samples as a backlog item).

### 2026-12-30 — P6: Export & history (A6/A7, history, reopen, delete, secure files)

- **Did:**
  - **Dashboard overview (A6/A7):** `DashboardController` returns the signed-in user's aggregate statistics — comparison count, total records analyzed, and the added / removed / modified / unchanged breakdown across every comparison (one `selectRaw` / `COALESCE` aggregate, not a row-per-comparison load) — plus their five most recent comparisons. `Dashboard.vue` shows two headline cards, the four change-type cards (`ComparisonSummaryCards`) and the recent list; a user with no comparisons gets an `EmptyState` with a quick "New comparison" action.
  - **History index (E6, reopen):** `ComparisonIndexController` renders `Comparisons/Index.vue` — every comparison the user has run, newest first, paginated at 10, each row linking through to `Show.vue`, which rebuilds its outcome from the stored results (ADR-13). A new `ComparisonTable` component renders the list, and the dashboard's recent list reuses it.
  - **Delete + secure files:** `ComparisonDestroyController` authorises with `Gate::authorize('delete', …)`, deletes the archived `comparisons/{id}` directory from the private `local` disk, then deletes the row (results cascade, D3), and redirects back to the history with a `success` flash.
  - **Shell:** `AppLayout`'s "All comparisons" item became a real link; the server now shares `flash.success` (`HandleInertiaRequests`) and the layout renders it as a dismissible banner.
  - **Tests:** `DashboardTest` (empty state, per-user aggregation isolation, five-most-recent cap), `ComparisonIndexTest` (ownership, ordering, pagination) and `ComparisonDestroyTest` (owner delete including results and archived files; non-owner forbidden).
- **Decisions:** ADR-14 — one `Comparison::toListPayload()` shape shared by both list screens, and a single shared `flash` prop. The destroy path removes the archived uploads *before* deleting the row and relies on the database cascade for the results. Aggregation is a single query so the dashboard stays cheap as history grows.
- **Verification:** `php artisan test` → **124 passed, 538 assertions** · `npm run types:check` clean · `npm run build` succeeds · `vendor/bin/pint --test` clean (93 files) · `vendor/bin/phpstan analyse --memory-limit=1G` → no errors · `npm run check` clean (34 files). The HTTP tests required `npm run build` first (ADR-10).
- **Commit:** `d61a298`
- **Next task:** P7 — quality & polish (responsive states E8, loading/error/empty states F6, remaining quality tests F1/F2/F4, security checks F5) and the last two E6 pages (`Comparisons/Processing`, `Settings`); then P8 — GitHub publication.

### 2026-12-29 — P5: Comparison workflow (B1–B11)

- **Did:**
  - **Step 1 – Upload (B1/B2):** `ComparisonUploadController` + `StoreComparisonUploadRequest` + `ValidCsvFile` stage both files on the private `local` disk under `drafts/{uuid}` (via `ComparisonDraftStore`, `ComparisonDraft`, `DraftFile`), enforcing CSV readability, the size limit and the row limit — each with its own message; a fresh upload replaces the previous draft and its files. `Create.vue` + `FileDropzone.vue` are the UI.
  - **Step 2 – Preview (B3/B4):** `ComparisonPreviewService::build()` describes each file (headers, five sample rows, row/column counts, malformed-row count, detected encoding) and returns the columns shared by both files and those unique to each side. `FilePreview.vue` renders the tables and flags the unique columns.
  - **Step 3 – Configure + identifier validation (B5/B6):** `ComparisonConfigureController::show()` renders `Configure.vue` (identifier select, per-column checkboxes with select-all/none, the four normalization toggles). `ValidIdentifierColumn` parses both files and rejects an identifier that is absent from either file or that has empty/duplicate values, naming the offending rows.
  - **Step 4 – Run (B7):** `ComparisonRunner::run()` parses → compares → persists (results inserted in `INSERT_CHUNK = 500` batches, D4) → archives the staged files to `comparisons/{id}` → clears the session draft, all inside the request. `RunComparisonRequest` drives it; a `ComparisonException` (duplicate/empty identifier caught late) or a `CsvParseException` returns the user to the step with the error intact.
  - **Steps 5–6 – Results & details (B8/B9/B10):** `ComparisonShowController` renders `Show.vue` — summary cards, a results table filtered by change type, searched by identifier and paginated at 25, with an expandable per-record old-vs-new view (`RecordDifference.vue`) that highlights the changed columns. Filtering/search/pagination use a partial Inertia reload (`only: ['results', 'filters']`).
  - **Step 7 – Export (B11):** `ComparisonExportController` rebuilds a `ComparisonOutcome` from the stored results via `ComparisonOutcomeBuilder` (ADR-13) and streams the RFC 4180 CSV produced by `ComparisonExportService`.
  - **Isolation (A8):** `ComparisonPolicy` (`view`/`delete`) enforces per-user ownership on the show and export routes.
  - **Tests:** `ComparisonUploadTest`, `ComparisonConfigureTest`, `ComparisonRunTest`, `ComparisonShowTest` and `ComparisonDraftStoreTest`.
- **Decisions:** ADR-12 — drafts are session-staged with no database row until the run succeeds. ADR-13 — display and export both rebuild the outcome from persisted results, so a reopened comparison behaves exactly like a fresh one. The identifier is validated up front as its own rule (`ValidIdentifierColumn`) so the failure names the rows instead of surfacing as a generic run error.
- **Verification:** `php artisan test` → **113 passed, 436 assertions** · `npm run types:check` clean · `npm run check` clean (32 files) · `npm run build` succeeds · `vendor/bin/pint --test` clean (87 files) · `vendor/bin/phpstan analyse --memory-limit=1G` → no errors. The HTTP tests required `npm run build` first (ADR-10).
- **Commit:** `62b25b7`
- **Next task:** P6 — dashboard history (A6/A7), reopen, delete and secure-file handling; add the missing `Comparisons/Index` and `Comparisons/Processing` pages (E6).

### 2026-12-29 — P4: Frontend foundation

- **Did:**
  - Added the TypeScript type layer mirroring the server: `types/user.ts` (`User`, extracted from the old `auth.ts`), `types/comparison.ts` (`ChangeType`, `ComparisonStatus`, `ComparisonOptions`, `ComparisonResult`, `Comparison`) and an `index.ts` barrel.
  - Added the remaining UI primitives: `BaseBadge` (neutral/info/added/removed/modified variants), `BaseModal` (teleport + escape/backdrop close), `BaseTable` (typed `TableColumn`, `tbody`/`empty` slots), `EmptyState` (icon/action slots) and `LoadingState` (spinner, `role="status"`, explicitly no fake percentage).
  - Added `AppLayout` — a sidebar + header shell with a `lg:` grid, an off-canvas mobile nav, active-item marking driven by the Inertia component name, and a "Soon" state for routes that do not exist yet.
  - Rewired `Dashboard.vue` onto `AppLayout` + `EmptyState`, completing the dashboard shell started in P2.
- **Decisions:** navigation items carry an explicit `href` (guarded by `v-if`) and only use `component` to mark the active link, rather than deriving the URL from the component name. `LoadingState` is deliberately a spinner, never a percentage — the honest-loading rule from the brief. The page-component/manifest rule (ADR-10) still applies: new pages must be built before HTTP tests can render them. `CHANGELOG.md` and `PROJECT_ROADMAP.md` were added to `vite.config.ts` `fmt.ignorePatterns` so the project formatter never reflows these hand-maintained docs.
- **Verification:** `npm run check` clean (22 files formatted, 17 lint-clean) · `npm run types:check` clean · `npm run build` succeeds (598 modules) · `php artisan test` → **83 passed, 237 assertions** · `vendor/bin/pint --test` clean (66 files) · `vendor/bin/phpstan analyse --memory-limit=1G` → no errors.
- **Commit:** `76a457a` (formatter/ignore-pattern commit: `755aa46`).
- **Next task:** P5 — the comparison workflow (B1–B11), starting with B1 (upload step).

### 2026-12-29 — C7: Normalization options documented

- **Did:**
  - Documented each of the four options on `NormalizationOptions` with its default and **exact** effect: `trimWhitespace` (default on) removes leading/trailing whitespace and turns a whitespace-only cell into `""`; `emptyAsNull` (default on) treats that `""` as a missing value; `normalizeNumbers` (default off) rewrites recognised numbers to a canonical form; `normalizeDates` (default off) rewrites date-like values to ISO `Y-m-d`, day-first before month-first.
  - Recorded the **order** the rules are applied in and that the first rule to recognise a value wins, so an ambiguous value can always be explained.
  - Kept the documentation on the class next to the code (and on each promoted property) rather than in a separate file, so it cannot drift from the implementation; the roadmap and changelog point to it.
- **Decisions:** C7 is a documentation task, so the only file touched is the value object's docblock — **no behaviour change** and no new tests. The option keys (`trim_whitespace`, `empty_as_null`, …) are the persisted contract in `comparison_options`, which is why they are documented alongside `fromArray()` / `toArray()`.
- **Verification:** `php artisan test --filter=Unit` → **54 passed, 120 assertions** · `vendor/bin/pint --test` clean (66 files) · `vendor/bin/phpstan analyse --memory-limit=1G` → no errors.
- **Commit:** `12042f1`
- **Next task:** the comparison engine (P3, C1–C7) is complete — move to the frontend foundation (P4: `AppLayout`, UI primitives, TypeScript types) and then the comparison workflow (P5).

### 2026-12-29 — C6: Comparison engine edge cases

- **Did:**
  - Added `tests/Unit/Services/ComparisonEdgeCasesTest.php` (10 tests) that drive whole CSV files through parse → compare → classify, covering the brief's C6 list: columns in a different order (records still match, because columns are addressed by header name rather than position); columns left out of the comparison (an ignored column can change without the record reading as modified); whitespace-only differences; an empty value versus a whitespace-only value; `"1,000"` vs `1000` with number normalization on; `02/01/2024` vs `2024-01-02` with date normalization on; a Windows-1252 file compared against a UTF-8 file (both sides normalize to the same text); malformed rows (excluded from the comparison but reported on `ParsedCsv::$malformedRows`); a column present in only one file (reads as a **modification**, not an error); and header names compared case-sensitively (an `id`/`ID` mismatch throws `ComparisonException`).
  - The duplicate-identifier and empty-identifier cases from the C6 list were already pinned by `ComparisonServiceTest` (C3–C4), so they are not duplicated here.
- **Decisions:** **no production code changed.** This task existed to *prove* the C3–C4 policy rather than extend it; where a case already behaved correctly the test records the contract instead of introducing new behaviour. It confirms two semantics worth keeping: comparison columns are matched by header name (so a reorder is not a difference), and a column that exists in only one file stays a modification — the four change types keep meaning what they say.
- **Verification:** `php artisan test` → **83 passed, 237 assertions** · `vendor/bin/pint --test` clean (66 files) · `vendor/bin/phpstan analyse --memory-limit=1G` → no errors.
- **Commit:** `b34c168`
- **Next task:** C7 — document each normalization option's effect (and how the options are stored per comparison).

### 2026-12-29 — C5: CSV export (RFC 4180)

- **Did:**
  - Added `ComparisonExportService::export(ComparisonOutcome $outcome, string $identifierColumn): string`, writing through a `php://temp` buffer so nothing touches the filesystem.
  - Report shape: one row per record — the identifier, `change_type` (the human-readable label, e.g. `Modified`), `changed_fields` (comma-joined), then an `{column} (old)` / `{column} (new)` pair for every compared column. A value missing on one side exports as an empty cell, so added and removed records stay readable rather than showing "null".
  - Output follows RFC 4180: comma separator, double-quote quoting with embedded quotes doubled, **CRLF** record separators, and `escape: ''` to switch off PHP's non-standard backslash escaping.
  - Added 7 tests (`tests/Unit/Services/ComparisonExportServiceTest.php`), including a round-trip that reads the export back with the same RFC settings and one that exports a real `ComparisonService` run.
- **Decisions:** the export is built by `fputcsv` (not hand-rolled quoting) with the escape character disabled and an explicit CRLF `$eol`. `change_type` carries the enum's **label** rather than its raw value because the report is read by people. The service takes a `ComparisonOutcome`, so the same object serves both the immediate run and a re-export from stored results.
- **Verification:** `php artisan test` → **73 passed, 221 assertions** · `vendor/bin/pint --test` clean (65 files) · `vendor/bin/phpstan analyse --memory-limit=1G` → no errors.
- **Commit:** `c1f5eda`
- **Next task:** C6 — edge cases (column reorder, ignored columns, malformed CSV reporting, encodings) then C7 — documenting each normalization option's effect.

### 2026-12-29 — C3–C4: Comparison engine (identifier-keyed matching + classification)

- **Did:**
  - Added `ComparisonService::compare(ParsedCsv $old, ParsedCsv $new, string $identifierColumn, NormalizationOptions $options, ?array $columns = null)`. Both files are indexed into keyed maps — one lookup per record — so the cost is linear in the row count rather than quadratic (ADR-03, honouring the brief's O(n+m) requirement). Output order is old-file order followed by records that exist only in the new file.
  - Default column set is every header of either file except the identifier, in old-file order; an explicit column list is honoured verbatim. A column present in only one file is compared as `null` on the missing side, so it reads as a change rather than an error.
  - Added `DifferenceClassifier::classify()` (C4) — the one place that decides added / removed / modified / unchanged, and for a modification the exact list of changed columns. It deliberately treats a missing value (`null`) and an empty string as different.
  - Added the result value objects: `RowDifference` (record key, change type, old/new normalized values, changed columns), `ComparisonSummary` (the four tallies, mirroring the `total_*` columns, with `total()`), and `ComparisonOutcome` (differences + summary + compared columns).
  - Added `ComparisonException` for the cases the engine refuses to guess at: a missing identifier column, and identifier values that are empty or repeated. Messages name the offending values/rows (truncated with a "+N more" suffix) instead of failing silently.
  - Added 17 tests: `tests/Unit/Services/DifferenceClassifierTest.php` (6) and `tests/Unit/Services/ComparisonServiceTest.php` (11, including an end-to-end run over two real CSV files written by `CsvParserService`).
- **Decisions:** the engine **refuses** rather than guesses — ambiguous keys throw instead of silently dropping or overwriting a record, keeping the project's "no hidden behaviour" stance (C6 will make the policy configurable). `changedFields` is `null` unless a record was modified, so "changed columns" always means something. The identifier is matched through the same normalizer as the data, so `" 1 "` and `"1"` are the same record.
- **Verification:** `php artisan test` → **66 passed, 205 assertions** · `vendor/bin/pint --test` clean (63 files) · `vendor/bin/phpstan analyse --memory-limit=1G` → no errors.
- **Commit:** `9abdbcb`
- **Next task:** C5 — `ComparisonExportService` (RFC-4180-safe CSV export of the results).

### 2026-12-29 — Naming: DiffDeck → Changelith (final product name)

- **Did:**
  - Renamed the engine namespace directory `app/Services/DiffDeck` → `app/Services/Changelith` (via `git mv`, so history follows the files) and updated `namespace App\Services\Changelith;` in all five service/value-object files.
  - Updated every reference: the two engine unit tests, `tests/Pest.php` (temp-file prefix), `APP_NAME` in `.env` / `.env.example`, the `routes/web.php` and `resources/css/app.css` comments, and the `Auth/Login` subtitle.
  - Changed the logo mark from `D` to `C` in both `AuthLayout.vue` and `Dashboard.vue` so the brand matches the name.
  - Recorded the earlier auth refactor (`981cd1f`): `routes/auth.php` moved to the `Route::controller(...)->group(...)` form with `->name('password.email')` on the POST route; the four auth pages switched to `@/` alias imports; `BaseInput` gained `cursor-pointer`.
  - Refreshed the composer autoloader (`composer dump-autoload`) after the PSR-4 change.
- **Decisions:** the product is **Changelith** everywhere — code namespace, app name, docs and UI. A case-insensitive repo-wide search for the old name now returns nothing, so the rename is exhaustive rather than cosmetic. Capitalisation is title case (**Changelith**), per the confirmed choice.
- **Verification:** `composer dump-autoload` OK · `php artisan test` → **49 passed, 160 assertions** · `vendor/bin/pint --test` clean (55 files) · `vendor/bin/phpstan analyse --memory-limit=1G` → no errors · `npm run types:check` clean · `npm run build` succeeds.
- **Commit:** `1067bbc` (rename contract); preceding `981cd1f` (auth import/style refactor).
- **Next task:** C3/C4 — `ComparisonService` (identifier-keyed O(n+m) matching) + `DifferenceClassifier`.

### 2026-12-29 — C1–C2: CSV parsing & value normalization

- **Did:**
  - Added `CsvParserService` (native `SplFileObject`, ADR-02): reads a header row plus positional data rows, strips a UTF-8 BOM, best-effort detects and converts single-byte encodings to UTF-8, skips blank lines, keeps quoted fields (including embedded commas/newlines) intact, and reports — without failing — rows whose column count does not match the header. Unreadable files and header-less files throw `CsvParseException`.
  - Added the `ParsedCsv` read-only value object (headers, rows, `malformedRows`, `encoding`) with small helpers (`rowCount`, `columnCount`, `hasHeader`, `indexOf`).
  - Added `NormalizationOptions`, a read-only value object for the four configurable rules (trim, empty-as-null, numeric, date) that round-trips to/from the `comparison_options` JSON column.
  - Added `CsvNormalizerService`, applying those rules to a cell (and a whole row) to produce a canonical string (or null) for plain `===` comparison. Conservatively documented semantics: numbers via thousands-separator + trailing-zero rules, dates tried ISO-first then day-first; unrecognised values are returned unchanged.
  - Added `tempCsvFile()` test helper and 17 tests (`tests/Unit/Services/CsvParserServiceTest.php`, `CsvNormalizerServiceTest.php`).
- **Decisions:** the parser returns rows positionally and only trims headers — value trimming is a normalization concern (C2), so the raw file is preserved. Encoding detection is a documented best-effort (UTF-8 → Windows-1252 → ISO-8859-1) with a raw-bytes fallback rather than a hard failure. Number/date normalization is **opt-in** (off by default) to avoid silently rewriting identifiers.
- **Verification:** `php artisan test` → 49 passed, 160 assertions · `vendor/bin/pint` clean (55 files) · `vendor/bin/phpstan analyse --memory-limit=1G` clean.
- **Commit:** `d08dc26`
- **Next task:** C3/C4 — `ComparisonService` (identifier-keyed O(n+m) matching) + `DifferenceClassifier`.

### 2026-12-29 — D1–D3: Comparison data layer (migrations, models, factories)

- **Did:**
  - Added the `ChangeType` backed enum (`added` / `removed` / `modified` / `unchanged`) with a `label()` helper.
  - Created the `comparisons` migration: `user_id` (`cascadeOnDelete`), `name`, `identifier_column`, `status` (defaults to `completed`; reserved for the queued workflow in Phase Two), `comparison_options` JSON, old/new file name + path, four `total_*` counters, and an index on `user_id, created_at`.
  - Created the `comparison_results` migration: `comparison_id` (`cascadeOnDelete`), `record_key`, `change_type`, `old_values` / `new_values` / `changed_fields` JSON, an index on `comparison_id, change_type`, and a unique key on `comparison_id, record_key`.
  - Added the `Comparison` and `ComparisonResult` models with `ChangeType` / array casts and the `user` / `results` / `comparison` relationships; the `User` model gained a `comparisons` relationship.
  - Added `ComparisonFactory` and `ComparisonResultFactory` (with `added`, `removed`, `unchanged` states).
  - Added `tests/Feature/Database/ComparisonModelsTest.php` (relationships, casts, unique record key per comparison, cross-comparison reuse, cascade deletes) and `tests/Unit/ChangeTypeTest.php`.
- **Decisions:** the `status` column is included now (per D1) so Phase Two's queued statuses need no schema change; `record_key` is unique **per comparison** rather than globally. Pint also corrected two pre-existing style slips (`LoginRequest`, `bootstrap/app.php`).
- **Verification:** `php artisan migrate` (MySQL) succeeds · `php artisan test` → 32 passed, 126 assertions · `vendor/bin/pint` clean · `vendor/bin/phpstan analyse --memory-limit=1G` clean (no errors).
- **Commit:** `94b4dbb`
- **Next task:** P3/C1–C2 — `CsvParserService` and `CsvNormalizerService` (with tests) before the matching engine.

### 2026-12-29 — P1–P2: Infrastructure confirmed, Git initialized, authentication shipped

- **Did:**
  - Switched the connection to MySQL (`changelith`) and applied the baseline migrations.
  - Initialized Git and committed the baseline.
  - Built session authentication: registration, login, logout, forgotten-password and reset-password (controllers, Form Requests, `routes/auth.php`).
  - Built the auth screens (`AuthLayout`, `Auth/*`) and a minimal authenticated `Dashboard` shell, plus the Changelith Tailwind v4 design tokens and the first two UI primitives (`BaseInput`, `BaseButton`).
  - Root `/` now sends guests to login and signed-in users to the dashboard.
- **Decisions:** ADR-08 (MySQL + sqlite tests), ADR-09 (hand-built auth), ADR-10 (page components must be built), ADR-11 (login rate limiting) — all accepted.
- **Verification:** `php artisan test` → 23 passed, 104 assertions · `npm run types:check` clean · `vendor/bin/pint` clean · `npm run build` succeeds.
- **Commit:** `f7013cf`
- **Next task:** D1/D2 — `comparisons` and `comparison_results` migrations + models.

### 2026-12-29 — P0: Project inspection & tracking documents

- **Did:** Inspected the existing Laravel 13.49 / Inertia v3 / Vue 3 / TS / Tailwind v4 project; recorded versions, structure, and gaps; created `PROJECT_ROADMAP.md` and `CHANGELOG.md`.
- **Findings:** No auth scaffolding; DB was SQLite (spec wants MySQL); SSR enabled (`config/inertia.php`); Wayfinder routes present; no git repo.
- **Decisions:** ADR-01 … ADR-07 recorded.
- **Commit:** `3d9cceb`
- **Next task:** Confirm the infrastructure decisions, then start P2.
