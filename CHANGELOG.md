# Changelog

What changed for the people who use the project. Versions follow [SemVer](https://semver.org).

## Unreleased

### Added
- `deploy/`: a public demo in one small container with SQLite, reset to the sample data every night.
- Demo mode: a one-click sample account, no registration, and no visitor's text or file is stored.
- Shared links show a picture of the site above a band with the logo, the name and the address, instead of the plain logo.
- Sign-in is limited to five tries a minute for one account.

### Changed
- A guest sees "Zaloguj się" with an icon in the header instead of a cartoon face. A signed-in person has one avatar everywhere: their picture, or initials on a colour that comes from the name.
- Course cards show the title, the language, the number of lessons and the teacher in one order, and the course list shows whole flags instead of narrow strips.
- The cart, the profile and the admin tables turn into blocks on phones and tablets. A date chosen in the cart is saved at once.
- On a phone the enrolment card stands right under the picture of the course; the terms have their contents beside the text.
- One gap between the sections of every page, larger small text, no labels above headings.
- The home page counts courses, lessons and teachers in the database instead of promising small groups and "100%".
- With SQLite, search ignores the case of Polish letters, as it does with MySQL.
- Sample teachers have phone numbers that cannot belong to anybody, and they are no longer links.
- Enrolment statuses are shown in Polish.

### Security
- Packages with known vulnerabilities updated (Laravel, Symfony, axios, Vite and others).
- Signing out needs a POST with a CSRF token, so no link or picture on another site can do it.
- A new password signs the other browsers out. Registration and password changes are limited to six tries a minute.
- Avatars and course pictures: JPG, PNG or WEBP up to 2 MB and 4000 px, never SVG or GIF, under random names. A replaced upload is deleted, a picture of the project never is.
- The cart keeps only the date in the session and reads the course from the database.
- An enrolment accepts only a known status, the role cannot come from a form, and administrators cannot delete or demote their own account.
- The application sends the security headers itself, not only the demo container. The development containers listen on this computer only.

### Fixed
- After an update, a browser that had visited before could show the new pages with the old stylesheet. The addresses of styles and scripts now change with their content.
- Names with Polish letters, a hyphen or an apostrophe can be saved in the settings.
- The course list no longer fails on an address like `?name[]=a`, and `%` or `_` in the search is an ordinary character.
- Polish plural forms: "2 lekcje", "3 kursy".
- Expired forms and too many tries show a page of the site instead of a bare message.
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
