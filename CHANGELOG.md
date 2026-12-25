# Changelog

What changed for the people who use the project. Versions follow [SemVer](https://semver.org).

## Unreleased

### Added
- `deploy/`: a public demo in one small container with SQLite, reset to the sample data every night.
- Demo mode: a one-click sample account, no registration, and no visitor's text or file is stored.
- Sign-in is limited to five tries a minute for one account.

### Changed
- With SQLite, search ignores the case of Polish letters, as it does with MySQL.
- Sample teachers have phone numbers that cannot belong to anybody, and they are no longer links.
- Enrolment statuses are shown in Polish.

### Fixed
- The cart no longer makes the whole page scroll sideways on a phone, and table captions are not cut off.

## 1.1 (2026-12-07)

The language course site gets a notebook-style redesign, an admin dashboard and a working cart, and moves to Laravel 12.

### Highlights
- Squared-notebook redesign with a flashcard hero and self-hosted Literata and Lexend.
- Admin dashboard at /admin.
- The cart works, and the start date is checked on the server before enrolment.
- Laravel 12 with patched dependencies.
- Polish locale, dated sitemap and fitted titles.

### Added
- Admin dashboard at /admin.
- Shared accessibility panel.
- Tests for the cart route, date window, admin dashboard, labels and footer.

### Changed
- Course site rebuilt with accessible, indexable views; squared-notebook design system.
- Fonts self-hosted with Latin Extended; icons subset.
- Polish locale, dated sitemap, fitted titles and a light icon.
- Stock flag images replaced with public domain flags.
- README rewritten in the shared format, with a demo; code comments in English.

### Fixed
- One `cart.add` and one logout route, so the cart works and `route:cache` runs.
- Start date checked on the server before an enrolment is saved.
- Polish language labels; social links shown only when configured.
- The shared course list no longer replaces the paginator.
- Assets and dependencies served and installed correctly in Docker.
- Vulnerable dependencies updated and the app moved to Laravel 12.

**Live demo:** https://youtu.be/Rjnw00AN1Xw (video)

**Full changelog:** https://github.com/dawidolko/LanguageCourses-Project-Laravel/compare/ver1.0...ver1.1

## 1.0 (2026-02-15)

First release of the language course platform, a Laravel app for browsing courses and enrolling in them.

### Highlights
- Course library with enrolment.
- User management.
- Docker setup with automated configuration.

### Added
- Laravel course platform with enrolment and user management.
- Docker containerisation with automated setup.
- Demo video in the README.

**Live demo:** https://youtu.be/Rjnw00AN1Xw (video)

**Full changelog:** https://github.com/dawidolko/LanguageCourses-Project-Laravel/commits/ver1.0
