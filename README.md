# Changelith

**Compare files. Understand every change.**

Changelith is a web app for comparing two CSV files and seeing exactly what
changed. Upload a "before" and an "after" file, choose how records should be
matched and which columns matter, and Changelith tells you which records were
**added**, **removed**, **modified** or **unchanged** — down to the individual
cell — then lets you download the result as a CSV report.

---

## Features

- **A public landing page** at `/` that explains what Changelith does — the
  workflow, the four change types and the privacy stance — before anyone signs
  up. A visitor who is already signed in is sent straight to their dashboard.
- **Two-file upload** with drag & drop or a file picker, plus honest validation
  (a file must be a readable CSV, within the size and row limits).
- **File preview** before comparing: headers, sample rows, row/column counts,
  detected encoding, malformed-row count, and which columns the two files share
  or keep to themselves.
- **Configurable comparison**: pick the identifier column that matches records
  across the two files, choose the columns to compare, and turn normalization
  rules on or off.
- **Normalization rules** so real-world data compares the way a person expects:
  trim whitespace, treat empty values as null, equate numerically equivalent
  values (`1,000` = `1000`), and equate date-formatted values
  (`02/01/2024` = `2024-01-02`).
- **Honest results**: a count and a share for each of the four change types, a
  results table you can filter by category, search by identifier and page
  through, and an expandable old-versus-new view per record.
- **CSV export** that follows RFC 4180, so it opens cleanly in any spreadsheet.
- **Shareable read-only links**: hand a finished comparison to anyone with an
  unguessable link — the results and the CSV report, no account needed — and
  revoke it whenever you like.
- **Comparison history**: every run is stored, can be reopened later, and can be
  deleted by its owner (which also removes its archived files).
- **Dashboard overview**: a greeting, the four figures for comparisons run,
  records compared, changes detected and records unchanged as one ruled ledger, a
  change-type breakdown bar with a match rate, and your five most recent
  comparisons.
- **Per-user isolation**: comparisons, results and uploaded files are private to
  the account that created them — the sole exception being a comparison its owner
  has deliberately shared through a read-only link.
- **Responsive** by design: data tables collapse into readable stacked rows on a
  phone instead of shrinking or scrolling sideways.

## Tech stack

| Layer           | Choice                                                      |
| --------------- | ----------------------------------------------------------- |
| Framework       | Laravel 13 (PHP 8.3+)                                       |
| Bridge          | Inertia v3 (`inertiajs/inertia-laravel`, `@inertiajs/vue3`) |
| Front end       | Vue 3.5 + TypeScript (strict)                               |
| Styling         | Tailwind CSS v4 (CSS-first `@theme`, no JS config)          |
| Build           | Vite 8 via `vite-plus`                                      |
| Database        | MySQL (the test suite runs on in-memory SQLite)             |
| Routing helpers | Laravel Wayfinder (typed route functions)                   |
| Testing         | Pest 5 + `pest-plugin-laravel`                              |
| Quality gates   | Larastan (PHPStan) · Pint · `vue-tsc`                       |

## Screenshots

Screenshots are not committed yet. To capture them, run the app locally (see
[Getting started](#getting-started)) and take a screenshot of the public landing
page at `/`, then sign in and capture each screen in the
[demo walkthrough](#demo-walkthrough) below — dashboard, upload, preview,
configure, results, and the record-difference detail. Save them to a
`docs/screenshots/` folder and reference them here. Keeping real captures rather
than mock-ups is deliberate: the app should look like its screenshots.

## Requirements

- PHP **8.3+** (8.5 recommended)
- [Composer](https://getcomposer.org/)
- Node.js **22+** and npm
- MySQL **8+** (or MariaDB) — create an empty database named `changelith`

## Getting started

```bash
# 1. Clone and enter the project
git clone <your-fork-url> changelith
cd changelith

# 2. Create the database (MySQL), then point .env at it if needed
#    Defaults in .env.example: DB_HOST=127.0.0.1, DB_DATABASE=changelith, DB_USERNAME=root

# 3. Install everything and prepare the app
composer setup
```

`composer setup` runs the whole first-time setup for you: `composer install`,
copies `.env.example` to `.env`, generates the app key, runs the migrations,
installs the npm dependencies and builds the front end.

Then start the dev environment:

```bash
composer dev
```

This runs three processes together: the PHP dev server, the queue listener and
the Vite dev server. Open the app at the URL shown (with Laravel Herd that is
typically `http://changelith.test`).

> The front end must be **built** (`npm run build`, which `composer setup`
> does) for the Inertia pages to render — `app.blade.php` resolves each page
> component from the Vite manifest.

## Demo walkthrough

A ready-made pair of sample files lives in [`samples/`](samples):

- [`samples/customers-old.csv`](samples/customers-old.csv)
- [`samples/customers-new.csv`](samples/customers-new.csv)

They are two small snapshots of a customer list, chosen so a single comparison
shows every outcome. Run the demo end to end:

1. **Land on the public site** (`/`), read the overview, then **Register** a new
   account (or **Log in**) and land on the **Dashboard**.
2. Click **New comparison** and upload the two sample files — `Old file` gets
   `customers-old.csv`, `New file` gets `customers-new.csv`.
3. **Preview**: note the shared columns, the row/column counts and that both
   files parse cleanly.
4. **Configure**: choose `id` as the identifier column, compare the remaining
   columns, and turn on the **number** and **date** normalization rules
   (trim-whitespace and empty-as-null are already on by default).
5. **Run** the comparison and read the **summary**.
6. Explore the **results**: filter by change type, search by an identifier, and
   expand a modified record to see the old-versus-new values.
7. **Export** the CSV report and open it in a spreadsheet.
8. Go back to the **Dashboard** / **All comparisons**, reopen the comparison, and
   delete it.

### What the sample pair demonstrates

| `id` | Outcome       | Why                                                                                              |
| ---- | ------------- | ------------------------------------------------------------------------------------------------ |
| 1    | **Unchanged** | Same name; `1,000` equals `1000` (numeric rule) and `02/01/2024` equals `2024-01-02` (date rule) |
| 2    | **Modified**  | Name `Bob Smith` → `Bob Smith Jr.`, plan `Basic` → `Pro`                                         |
| 3    | **Unchanged** | Identical on every compared column                                                               |
| 4    | **Unchanged** | Identical on every compared column                                                               |
| 5    | **Removed**   | `Eve Adams` is present in the old file only                                                      |
| 6    | **Added**     | `Frank Moore` is present in the new file only                                                    |

Totals: **1 added · 1 removed · 1 modified · 3 unchanged**.

Turn the numeric and date rules **off** in the configure step and run again —
record `1` then becomes **modified**, which shows why normalization matters.

## Deployment

Changelith is a standard Laravel application. Beyond the web server it needs two
long-running pieces: **a queue worker** (comparisons run on the queue, which
`QUEUE_CONNECTION=database` in `.env.example` configures) and **the scheduler**
(the daily `changelith:prune-drafts` cleanup).

```bash
# 1. Install and build
composer install --no-dev --optimize-autoloader
npm ci && npm run build

# 2. Configure — set APP_ENV=production, APP_DEBUG=false, APP_URL and the DB_* values
cp .env.example .env
php artisan key:generate

# 3. Schema
php artisan migrate --force

# 4. Cache the configuration, routes and compiled views
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Destructive database commands (`migrate:fresh`, `db:wipe`, …) are refused in
production, so they cannot run by accident.

### Run the queue worker

A comparison is queued the moment it is started, so without a worker every new
comparison sits at `pending`. Supervise the worker and give it a lifetime so a
long-running process is recycled:

```ini
[program:changelith-worker]
command=php /path/to/changelith/artisan queue:work --sleep=3 --tries=3 --max-time=3600
directory=/path/to/changelith
autostart=true
autorestart=true
user=www-data
```

`--tries=3` matches the job's own retry policy. After every deploy run
`php artisan queue:restart` so the workers pick up the new code.

### Run the scheduler

The scheduler prunes abandoned wizard drafts once a day. A single cron entry
runs it:

```
* * * * * cd /path/to/changelith && php artisan schedule:run >> /dev/null 2>&1
```

### Uploads and results stay private

Archived uploads live on the `local` disk (`storage/app/private`), never under
`public/`, and every download — the owner's export and the public share link
alike — is streamed by the app after its own checks. Point the web server's
document root at `public/` and do not serve `storage/`.

## Testing & quality gates

```bash
# Run the test suite
php artisan test

# Everything the project treats as "done" locally:
# Pint (style) + PHPStan (types) + Pest (tests)
composer test

# The same gate CI uses, plus the front-end checks
composer ci:check
```

Individual front-end checks:

```bash
npm run types:check   # vue-tsc --noEmit
npm run check         # formatter + linter
npm run build         # production build
```

The test suite covers authentication, the CSV parser and normalizer, the
comparison engine and its edge cases, the export service, the full upload →
preview → configure → run → results → export flow, authorization and private
storage, the history and dashboard, the export route end to end, and the public
share link — its results page and download, who may create or revoke it, and the
rate limit on the unauthenticated routes.

## Project structure

```
app/
  Http/Controllers/        Request handling (Marketing, Auth, Dashboard, Comparisons)
  Http/Requests/           Form request validation
  Models/                  Comparison, ComparisonResult, User
  Policies/                ComparisonPolicy (owner-only view/delete/export)
  Rules/                   ValidCsvFile, ValidIdentifierColumn
  Services/Changelith/     The engine: CSV parsing, normalization, comparison,
                           classification, export, outcome building
resources/js/
  pages/                   Inertia pages (Marketing, Auth, Dashboard, Comparisons)
  components/              Layouts, UI primitives, comparison and marketing components
  types/                   Shared TypeScript types
samples/                   Sample CSV pair for the demo walkthrough
```

## Documentation

- [`PROJECT_ROADMAP.md`](PROJECT_ROADMAP.md) — single source of truth for what is
  built, what is next, and why (including the architectural decision log).
- [`CHANGELOG.md`](CHANGELOG.md) — what changed, entry by entry.

## License

Changelith is open-source software licensed under the [MIT license](LICENSE).
