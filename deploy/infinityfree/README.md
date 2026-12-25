# InfinityFree deployment

Follow the [performance upgrade and rollback steps](../../docs/OPERATIONS.md#performance-deployment) for database indexes.

Run `php deploy/infinityfree/package.php` from the project root with Composer, 64-bit PHP 8.2+ and ZIP enabled. Back up the existing site and database before uploading.

- `htdocs/` contains the files to upload. Keep this generated folder clean. Move it aside before rebuilding if you have made changes.
- `infinityfree.zip` and `htdocs/` contain credentials. Keep both private.
- `local/` contains local dependencies and any private notes or previous builds. Never upload this directory.
- The builder copies the Git-ignored `settings.php` into each release. On a fresh checkout, copy `templates/settings.php` to `settings.php` and configure it once. Update this private copy when credentials change. Keep the templates free of secrets.
- The packaged `App.php` uses the HTTPS site root and clean URLs. CodeIgniter fills the packaged `Database.php` default connection from `settings.php`. Run `php deploy/infinityfree/verify.php` after building to check the effective configuration without connecting to MySQL.

1. Enable HTTPS. Prepare the database locally using the [first deployment steps](../../README.md#first-deployment), then import the SQL into the assigned MySQL database with phpMyAdmin. For an existing database, migrate a backup and preserve the data. Keep SQL files outside the web root.
2. Upload only the contents of the generated local `htdocs/` folder directly into a clean domain `htdocs` using FTP. Show hidden files and include the root, `assets/` and `portal-private/` `.htaccess` files inside `htdocs/`. The root `.htaccess` must be the one generated from `deploy/infinityfree/templates/.htaccess`; the repository and deployment directory each deny direct access. The root should contain `index.php`, `assets` and `portal-private`. Do not upload the repository, local `.env` or ZIP.
3. Confirm `/portal-private/vendor/composer/installed.json` is forbidden (403). If private files are readable, take the site offline, correct the access rules and rotate exposed credentials.
4. Register `https://ictdepartment.page.gd/auth/google/callback` in the Google OAuth client. Preserve `portal-private/writable` on updates, including the encryption key and uploads.
5. Open the domain root (not `/public/index.php`): the package serves the public assets and front controller from the root while keeping application files under `portal-private`. Check the homepage, login and a protected route. If startup fails, inspect the newest `portal-private/writable/logs` entry or the hosting PHP error log. Keep error display off. Check PHP extensions, complete vendor transfer and writable directories. Restore the backed-up site and matching database to roll back.
