# The public demo

`languagecourses.dawidolko.pl` runs from this folder: one container of at most 160 MB with nginx, PHP-FPM and one SQLite file. The file is built from the seeders at every start and again every night at 02:00 UTC, so there is no database server and nothing to back up.

| File | What it is |
| --- | --- |
| `Dockerfile`, `Dockerfile.dockerignore` | The image, built on the server |
| `nginx.conf`, `nginx-headers.conf`, `php-fpm.conf`, `php.ini`, `start.sh` | What runs in the container |
| `compose.yaml`, `.env.example` | Project `demo-languagecourses`, no published port, the network of the shared nginx |
| `demo.env.example`, `init-env.sh` | The settings, with a key and an administrator password made on the server |
| `release.sh` | Builds a commit, starts it, checks two pages and goes back when they do not answer |
| `languagecourses.dawidolko.pl.conf` | The server block for the shared nginx |

## First start

On the server, in a clone of this repository:

```bash
sudo deploy/init-env.sh
sudo deploy/release.sh main
```

Then point the DNS name at the server, add it to the certificate, copy `languagecourses.dawidolko.pl.conf` to the sites of the shared nginx, test the configuration and reload it.

```bash
curl -sI https://languagecourses.dawidolko.pl/ | grep -iE '^HTTP|x-robots-tag|content-security-policy'
```

## A new version

```bash
sudo git fetch origin
sudo deploy/release.sh origin/main
```

## What the demo does differently

`DEMO_MODE=true` turns on `App\Http\Middleware\DemoMode` (settings in `config/demo.php`):

- Registration is off. One button on the login page signs in as a sample customer.
- Only the writes named in `config/demo.php` pass: signing in and out, the cart, enrolment and withdrawing an enrolment that waits for approval. Account data, uploads and every change in the admin panel are refused, so no text of a visitor is stored.
- Search engines are kept out until `DEMO_INDEX=true`.
- `php artisan app:reset-demo` puts the sample data back at any time.

The administrator is the first account in `database/seeders/UsersSeeder.php`; its password on the server is `DEMO_ADMIN_PASSWORD` in `/etc/demos/languagecourses.env`, readable by root only.
