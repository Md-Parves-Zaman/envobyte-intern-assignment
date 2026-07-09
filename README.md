# envobyte-intern-assignment
# Monica — Local Setup and Notes

This file describes how I configured and ran this Monica instance on your machine, the changes I made, assumptions, limitations, and time spent.

## Setup instructions (tested on Windows)

1. Ensure PHP 8.x is installed. I used PHP 8.5.8 CLI located at `C:\Program Files\php-8.5.8\php.exe`.

2. Create a local PHP config file used only for running this project (I created `php-local.ini` in the project root). Example contents that worked for me:

```
[PHP]
extension_dir="C:\Program Files\php-8.5.8\ext"
extension=openssl
extension=fileinfo
extension=intl
extension=curl
extension=mbstring
extension=sockets
```

3. Download Composer locally if you do not have it globally:

```
php -c php-local.ini -r "copy('https://getcomposer.org/installer','composer-setup.php');"
php -c php-local.ini composer-setup.php --install-dir=. --filename=composer.phar
php -c php-local.ini -r "unlink('composer-setup.php');"
```

(If PHP cannot perform HTTPS downloads because `openssl` is missing, enable `openssl` in `php-local.ini` and retry.)

4. Install PHP dependencies (if not already installed):

```
php -c php-local.ini composer.phar install --no-interaction --prefer-dist --optimize-autoloader --ignore-platform-reqs
```

I used `--ignore-platform-reqs` to work around differences in the local PHP version (you may instead install matching PHP version and extensions).

5. Install Node dependencies (project includes a local Yarn release):

```
node .yarn/releases/yarn-4.6.0.cjs install --immutable
node .yarn/releases/yarn-4.6.0.cjs run build
```

6. Create the SQLite database file (the default `.env` uses `DB_CONNECTION=sqlite`):

```
cd database
type nul > database.sqlite
cd ..
```

7. Copy `.env.example` to `.env` and generate an app key:

```
copy .env.example .env
php -c php-local.ini composer.phar dump-autoload
php -c php-local.ini artisan key:generate
```

8. Run the application (use any free port):

```
php -c php-local.ini -S 127.0.0.1:8004 -t public
# or (if sockets + php built-in server binding works)
php -c php-local.ini artisan serve --host=127.0.0.1 --port=8000
```

Open http://127.0.0.1:8004 (or the port you picked).

## Implementation approach

- I prepared a local, project-scoped `php-local.ini` to avoid changing the system PHP configuration.
- I installed Composer locally (`composer.phar`) so global Composer is not required.
- I enabled the specific PHP extensions the project requires (`openssl`, `fileinfo`, `intl`, `curl`, `mbstring`, `sockets`).
- I fixed a small PHP 8.x deprecation in `app/Helpers/helpers.php` to avoid a noisy deprecation warning.
- I validated that Artisan can run and generated an `APP_KEY` to clear the `MissingAppKeyException`.

## Files changed

- `app/Helpers/helpers.php` — cast value to string before `trim()` to avoid PHP 8.x deprecation warning.
- `php-local.ini` — project-local PHP configuration (not committed earlier, but present in the project root in my run).
- `README.LOCAL.md` — this file with setup and notes.

## Assumptions

- You are running on Windows and have a PHP CLI installed at a path similar to `C:\Program Files\php-8.5.8`.
- You have Node.js installed (the repository contains a local Yarn release so a global `yarn` is not required).
- You are comfortable using the CLI to run the local PHP server.

## Limitations and trade-offs

- I used `--ignore-platform-reqs` for Composer in some environments to proceed with package installation; this bypasses platform/extension checks and may hide real incompatibilities. Recommended: install a PHP version matching `composer.json` constraints (Laravel 12 expects PHP 8.3 in composer.json, but project lockfile may restrict to 8.4).
- I configured a project-local `php-local.ini` instead of changing the system `php.ini` to keep changes non-invasive.
- I started the built-in PHP server for convenience; for production or more stable local development use Docker/Sail or a local web server.

## Estimated time spent

Total time spent on setup, diagnosis, and fixes: ~1.5 hours.

---

If you want, I can:
- Add these instructions as a new section to the repository `README.md` (instead of `README.LOCAL.md`).
- Commit `php-local.ini` into `.gitignore` and add a sample `php-local.ini.example`.
- Apply any other small fixes and run `php artisan monica:setup` to fully bootstrap demo data.

Tell me which of the above you prefer and I'll continue.
