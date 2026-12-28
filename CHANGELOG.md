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
- `PROJECT_ROADMAP.md` — the project's source of truth for MVP tasks, phases,
  architectural decisions, and Phase Two features.
- `CHANGELOG.md` — this file.

### Notes
- Project inspected: Laravel 13.49.0 · PHP 8.5.13 · Inertia v3 · Vue 3.5 ·
  TypeScript (strict) · Tailwind CSS v4 · Pest 5 · Laravel Wayfinder.
- Pending decisions before backend work begins: database engine (SQLite → MySQL)
  and authentication approach (hand-built vs. starter kit).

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
