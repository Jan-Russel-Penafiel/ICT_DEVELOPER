# ICT Service Portal

CI4 workflow portal for campus ID issuance, lost-ID payments, institutional-account CSV preparation, password-reset verification, and hardware repair tracking.

## First deployment

1. Set `app.baseURL` and the MySQL connection in `.env`. Point Apache's document root to `public/`.
2. Install dependencies with `composer install --no-dev --optimize-autoloader`.
3. Run `php spark migrate --all` and `php spark db:seed IctFoundationSeeder`.
4. Create the first ICT Director account without putting a password in source control:
   `php spark shield:user create -n ict-director -e ict-director@your-school.edu -g ict_director`
5. Sign in as the ICT Director and open **Staff Accounts** to create additional staff accounts.

Existing installations should back up the database and run `php spark migrate --all` before serving the updated code. The migration copies legacy portal settings into `ict_settings` and keeps the source rows. If you roll the code back after editing settings, restore the settings from a backup or copy the current values back to the legacy storage before resuming writes.

## Role dashboards

After password or Google sign-in, clients land at `/client/dashboard` and staff land at `/staff/dashboard`, including when they started from another protected page. The **Dashboard** navigation link returns to the overview from any signed-in page. Clients see their own requests. ICT Directors, Triads, and Super Staff see service queue summaries. The other staff roles see their own assignments, including supervisor assignments for the ICT and MIS chiefs. Each dashboard shows open and closed requests, recent status, and unread notifications.

## Support Chat and portal search

The signed-in search bar searches repair requests, institutional email requests, password-reset tickets, Campus ID registrations, and replacement requests directly in the application database. Clients search their own requests; regular staff search assigned work; supervisors search their supervised staff's work and eligible low-risk queue records; ICT Directors, Triads, and superstaff can search broader queues. Search results link to the matching page with the record highlighted. Internal search terms and record data are not sent to Gemini.

Support Chat is available to signed-in and public visitors. Responses are grounded only in the portal's FAQ knowledge catalog; questions outside that system information receive a notice instead of a general-knowledge answer. It does not access account records or perform portal actions. Chat messages, recent conversation history, and the FAQ catalog are sent to Google Gemini, so users should not enter passwords or sensitive personal information. Requests are rate limited.

Set `GEMINI_API_KEY` in the server's ignored `.env` file; never place the key in browser code or commit it. Support Chat automatically tries Gemini 2.5 Flash, then Gemini 2.5 Flash-Lite when the first model is unavailable, rate-limited, or temporarily failing. Configure their order with `GEMINI_MODELS`; only these supported Gemini 2.5 free-tier models are accepted. The older `GEMINI_MODEL` setting remains supported as the first-choice model when `GEMINI_MODELS` is unset. Google currently limits Gemini 2.5 API access to projects that have actively used those models before, and free-tier availability and quotas can change; check Google's [Gemini API pricing](https://ai.google.dev/gemini-api/docs/pricing) and [deprecation notes](https://ai.google.dev/gemini-api/docs/deprecations) before deployment. Gemini 2.0 API models were shut down on June 1, 2026.

## Docker

Docker Compose starts the app on Apache/PHP 8.2 and a persistent MySQL 8.4 database:

1. Run `docker compose up --build -d`.
2. Open `http://localhost:8080`, then run `docker compose exec app php spark migrate --all` and `docker compose exec app php spark db:seed IctFoundationSeeder`.
3. Create the first ICT Director account with `docker compose exec app php spark shield:user create -n ict-director -e ict-director@your-school.edu -g ict_director`.

Compose uses development-only database credentials by default. If present, the root `.env` file is passed to the app container for settings such as email and Google sign-in, but is not copied into the image; Compose's database and URL settings take precedence. Before exposing the app beyond a local machine, set `MYSQL_PASSWORD`, `MYSQL_ROOT_PASSWORD`, `APP_BASE_URL`, and `CI_ENVIRONMENT` in the Compose `.env` file to secure values and the correct URL. Uploaded and private files are stored in the `writable` volume; database data is stored in `mysql_data`. Stop the containers with `docker compose down`; add `--volumes` only when intentionally deleting their persistent data.

## Google sign-in

Set `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, and `GOOGLE_REDIRECT_URI` in `.env`, then add that exact URI under the OAuth client's authorized redirect URIs in Google Cloud Console. For the default local configuration, use `http://localhost/ict/public/index.php/auth/google/callback`. In production, set it to the deployed HTTPS URL for `site_url('auth/google/callback')`, including any configured subdirectory or index path. Run `php spark migrate --all` to add the unique, nullable `users.google_id` column.

Google sign-in accepts only verified `@sksu.edu.ph` accounts that match an existing, active portal account. Staff accounts remain ICT Director-managed. A first public request automatically creates a client account with only the `requester` role; the requester must sign in with the matching verified SKSU Google account to view their request history and notifications. Client accounts use a random undisclosed password rather than a shared default password.

On shared hosting, upload the tracked `writable/cache/index.html` so the cache directory is present, and ensure PHP can write to both `writable/cache` and `writable/session` in the hosting file manager. Session-backed CSRF requires the session directory to be writable. Set `app.baseURL` to the canonical HTTPS URL where `public/` is served (include `/public/` if it remains in the URL). Keep `app.indexPage` as `index.php` when the host requires it; application route links use `site_url()` to honor this setting. Do not make writable directories world-writable (`777`).

Select2 and SweetAlert are progressive enhancements: native selects and browser alert/confirmation dialogs remain available if their external CDN scripts cannot load.

Public request forms collect an SKSU institutional email and automatically associate the submitted request with its client account. Clients can see only their own requests at `/client/requests`, submit further requests from its form modal, and review status notifications at `/client/notifications`. Public routes also include `/register/{token}`, `/track`, `/reset-request`, `/replacement-request`, `/institutional-email-request`, and `/repair-request`. Staff routes begin at `/staff`. Institutional accounts are imported as a student-number CSV or XLSX roster for one selected campus and section; every listed student must already be registered in that same campus and section.

Photos are deliberately saved beneath `writable/private/`, never under `public/`. Configure SMTP before enabling any email notices. The repair form uses a print stylesheet instead of Dompdf because the currently available Dompdf release is blocked by Composer security advisories.

Task assignment, routing, and status-change email notifications are queued so SMTP delivery does not block the user's request. Run `php spark migrate --all` before starting the worker. On Windows/XAMPP, install and start the auto-launching worker with `powershell -ExecutionPolicy Bypass -File .\scripts\install-email-worker-task.ps1`; it runs at the current user's logon and restarts if the worker exits. Remove it with the same command plus `-Unregister`. On Linux, replace `/path/to/ict` in `deploy/cron/email-notifications` and install the entry with `crontab`; it processes up to 25 messages each minute. Failed deliveries retry automatically with backoff; inspect `email_notification_queue` rows marked `failed` and the application logs when troubleshooting.

## Test notes

Run `composer test`. The included CI4 example database tests require PHP's `sqlite3` extension; production uses MySQL. Confirm `gd`, `mbstring`, `zip`, `xml`, and `intl` are enabled for uploads, QR codes, and spreadsheet files.

# CodeIgniter 4 Application Starter

## What is CodeIgniter?

CodeIgniter is a PHP full-stack web framework that is light, fast, flexible and secure.
More information can be found at the [official site](https://codeigniter.com).

This repository holds a composer-installable app starter.
It has been built from the
[development repository](https://github.com/codeigniter4/CodeIgniter4).

More information about the plans for version 4 can be found in [CodeIgniter 4](https://forum.codeigniter.com/forumdisplay.php?fid=28) on the forums.

You can read the [user guide](https://codeigniter.com/user_guide/)
corresponding to the latest version of the framework.

## Installation & updates

`composer create-project codeigniter4/appstarter` then `composer update` whenever
there is a new release of the framework.

When updating, check the release notes to see if there are any changes you might need to apply
to your `app` folder. The affected files can be copied or merged from
`vendor/codeigniter4/framework/app`.

## Setup

Copy `env` to `.env` and tailor for your app, specifically the baseURL
and any database settings.

## Important Change with index.php

`index.php` is no longer in the root of the project! It has been moved inside the *public* folder,
for better security and separation of components.

This means that you should configure your web server to "point" to your project's *public* folder, and
not to the project root. A better practice would be to configure a virtual host to point there. A poor practice would be to point your web server to the project root and expect to enter *public/...*, as the rest of your logic and the
framework are exposed.

**Please** read the user guide for a better explanation of how CI4 works!

## Repository Management

We use GitHub issues, in our main repository, to track **BUGS** and to track approved **DEVELOPMENT** work packages.
We use our [forum](http://forum.codeigniter.com) to provide SUPPORT and to discuss
FEATURE REQUESTS.

This repository is a "distribution" one, built by our release preparation script.
Problems with it can be raised on our forum, or as issues in the main repository.

## Server Requirements

PHP version 8.2 or higher is required, with the following extensions installed:

- [intl](http://php.net/manual/en/intl.requirements.php)
- [mbstring](http://php.net/manual/en/mbstring.installation.php)

> [!WARNING]
> - The end of life date for PHP 7.4 was November 28, 2022.
> - The end of life date for PHP 8.0 was November 26, 2023.
> - The end of life date for PHP 8.1 was December 31, 2025.
> - If you are still using below PHP 8.2, you should upgrade immediately.
> - The end of life date for PHP 8.2 will be December 31, 2026.

Additionally, make sure that the following extensions are enabled in your PHP:

- json (enabled by default - don't turn it off)
- [mysqlnd](http://php.net/manual/en/mysqlnd.install.php) if you plan to use MySQL
- [libcurl](http://php.net/manual/en/curl.requirements.php) if you plan to use the HTTP\CURLRequest library
