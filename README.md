# ICT Service Portal

CI4 workflow portal for campus ID issuance, lost-ID payments, institutional-account CSV preparation, password-reset verification, and hardware repair tracking.

## InfinityFree deployment

See the [InfinityFree deployment folder](deploy/infinityfree/README.md) for build instructions and the upload checklist.

## First deployment

1. Set `app.baseURL` and the MySQL connection in `.env`. Point Apache's document root to `public/`.
2. Install dependencies with `composer install --no-dev --optimize-autoloader`.
3. Run `php spark migrate --all` and `php spark db:seed IctFoundationSeeder`.
4. Create the first ICT Director account without putting a password in source control:
   `php spark shield:user create -n ict-director -e ict-director@your-school.edu -g ict_director`
5. Sign in as the ICT Director and open **Staff Accounts** to create additional staff accounts.

Existing installations should back up the database and run `php spark migrate --all` before serving the updated code. The migration copies legacy portal settings into `ict_settings` and keeps the source rows. If you roll the code back after editing settings, restore the settings from a backup or copy the current values back to the legacy storage before resuming writes.

## ID registration and completed records

Run `php spark migrate` before deploying. The registration migration adds five nullable columns. Existing links keep their current destinations.

**Campus Registration Links** lets a director or Super Staff member create a window with a published Google Forms responder link. Directors can edit existing links. Paste a standard `forms.gle` or `docs.google.com/forms/.../viewform` URL. Leave both Google fields empty for portal registration. Submit Request and campus QR codes check the window and embed the selected form in the portal. Prefer the full published /viewform URL. Test in a signed-out browser. Google sign-in restrictions, file upload questions, and browser cookie policies may prevent embedding. Use a compatible form or the portal registration option in those cases. Anyone with the Google URL can still reach Google directly, so also manage response availability and consent in Google Forms.

**ID Queue and private Google Sheets**

The campus preview follows the **printedID.xlsx** layout through column U. Column I is a spacer. Columns S–U stay blank unless the sheet includes additional year, section or release fields. Photo, signature, birthday, address, contact person, second contact number, full name and QR are read-only preview fields. File paths and QR values appear as text. Select a cell to see its full value in the formula bar. These extra fields are excluded from completed-ID imports.

Click a row or drag down to select multiple rows. The blue selection outline and address are temporary. Choose **Fill color** for a persistent highlight. **Save to Google Sheets** writes changes to mapped cells, including highlights, status, text color, font, bold, italic, strikethrough, alignment, wrapping, right-angle rotation, box borders and number formats. The same button saves formatting alone. **Undo** and **Redo** apply to formatting. **Paint format** copies a cell’s appearance. Zoom, gridlines and formula bar visibility are local. Formatting in read-only previews and the portal request table stays local.

While the page is visible, **Live** checks for campus data and visible cell formatting about every 10 seconds. Checks pause during edits and back off on failures. Refresh after changes to the worksheet layout. The sync uses the existing Google connection and staff permissions. It requires no background worker.

1. Enable the Google Sheets API and Google Forms API for the OAuth web client already configured in the server environment with GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET and GOOGLE_REDIRECT_URI. Register the exact existing auth/google/callback URL in Google Cloud. Allow the staff account in the consent configuration. Keep the spreadsheet restricted to authorized staff. Never publish a student roster to the web.
2. For form responses, save the form editor ID on the campus link and link the Google Form to a spreadsheet under Responses. For an existing roster, convert printedID.xlsx to a private Google Sheet. Use FIRST NAME, LASTNAME, ID NUMBER, CAMPUS, COURSE and CONTACT NUMBER in row 1. The XLSX optional fields below also work. Format ID and phone numbers as plain text and release times as YYYY-MM-DD HH:mm:ss in Manila time. Use columns A through Z and at most 2,500 data rows (6 MB response).
3. In **ID Queue**, choose **Open a Google Sheet** beside Global Search, then **Connect Google Sheets** and approve the requested permissions. All staff roles with ID Queue access can edit mapped spreadsheet data within their campus scope. Directors and Super Staff also grant read-only response access for monitoring. This is separate from sign-in. Choose the registration window. Leave the spreadsheet field empty for the linked form or paste the spreadsheet URL or ID. Enter the exact worksheet name for any tab other than the first, even if the URL includes a tab ID. Choose **Open sheet**. The grid shows mapped campus fields. Select a worksheet tab above the grid to switch sheets. **Refresh** reads Google again.
4. **Add to queue** pre-fills the staff request dialog. Verify the details, complete missing fields and confirm consent. For a roster of already released IDs, eligible import staff can instead select **Import released IDs into Completed Tasks** after the release date. This covers the entire selected campus including filtered rows. Review the roster and confirm actual handover before importing. The portal rechecks the preview, skips existing students and records source GSHT. Import is manual. It never changes the source sheet.
5. Editing opens automatically for all ID Queue roles. If your saved connection only allows viewing, the portal requests Google Sheets editing permission when you open the roster. Approve the request to return to the same worksheet with editing active. Canceling keeps your connection and stops automatic prompts for the rest of the session. Choose **Allow Google Sheets editing** to retry. Your Google account also needs Editor access to the file. Click a **row number** to edit across a row or a **column letter** to edit down the visible page. Double-click a cell or start typing to edit it directly. Paste a tab-separated range starting at a selected cell. In column mode, **Ctrl+Enter** fills the visible page with the active value. Click the column name to sort. Search, sorting and paging retain drafts. **Escape** reverts the current input. **Discard changes** clears all draft pages.
   Edits, pasted values and formatting stay in the browser until you select **Save to Google Sheets**. Leaving the sheet, disconnecting or signing out never saves a draft. Save up to 500 changed cells at once. A batch containing only print colors can cover all 100 rows on the current page. If a save fails, review the error before retrying. If another person changed the data, copy drafts you need before refreshing. Refreshing discards unsaved edits. Formatting a protected value leaves its contents intact. Campus, student number, calculated values and handover details stay protected. The portal writes literal values and leaves MySQL student records unchanged. To roll back the editor, restore the previous ID sheet routes, controller, services, views and assets together. Restoring the code leaves Google Sheet changes in place.
6. To open another existing spreadsheet, choose **Open a Google Sheet → Add another sheet**. Check the registration window, paste the spreadsheet URL or ID, optionally enter a worksheet name and choose **Open sheet**. Use **Saved spreadsheets** and **Open sheet** to switch back. Each readable roster keeps its last worksheet per registration window and staff account. All files use the same Google connection and must be accessible to that account. Opening a file creates no Google files or tabs.
7. Every ID Queue role keeps its own account’s connection and last worksheet across portal sign-outs and browser sessions. Temporary errors leave the connection saved. If Google no longer accepts the saved authorization, select **Reconnect Google**. **Disconnect Google** removes the current account’s credential and editing permission across portal sessions while keeping saved sheets for next time. To revoke the grant at Google, use your Google account permissions page. To roll back, restore the previous Google ID service, controllers, views and scripts together. Keep the connection table and encryption key intact.

Saved spreadsheets survive sign-out. Google access renews automatically. Live updates retry temporary failures. Use **Retry** during an outage or **Reconnect Google** if Google requires new consent. No schema change is needed. Older versions can read the active selection but may discard other saved entries on the next switch.

**Google 403 access_denied during testing**

If Google says ICT SYSTEM is limited to approved testers, select the Google Cloud project that owns the portal's GOOGLE_CLIENT_ID. Check the client under **Google Auth Platform → Clients**. In [Audience](https://console.cloud.google.com/auth/audience), choose **Test users → Add users**, enter the exact Google account used for **Connect Google Sheets**, and save. Return to ID Queue and reconnect with that account. If Google stops on its own error page, use the browser's Back button to return to the portal. The account also needs access to the selected spreadsheet and, for linked responses, the form. If an approved tester is still blocked, check Google Workspace app access policies with the administrator.

**ID Queue print status**

Run `php spark migrate` before deploying these changes. The new table stores the worksheet identity, student number, display name, current status, staff ID and time. Keep it and the status logs if you roll back the application. The migration refuses to drop populated history. Rolling back code leaves saved Google edits in place.

Click any ID data cell to highlight the entire row. Drag down, Shift-click another row or use Shift+Down to select multiple visible rows. Alt-click to select one cell, or Shift-click a column heading to select the visible column. Selection enables **Save to Google Sheets** without changing records. If there are no pending edits, open **Save to Google Sheets**, choose **Sky Blue – Ready to print** or **Yellow – Printed** under **Print status**, then click **Save**. Cancel leaves the selection unchanged. You can also apply a color first and then click Save to send all pending changes together. Printed IDs appear in Completed Tasks after the save succeeds. Fill color changes status. Text color changes lettering only. Wait for **Saved**.

In **Completed Tasks** or **ID Tasks**, select a reference to open and highlight its queue row. Sheet prints open the matching tab and page in the connected spreadsheet. If the original row is unavailable, the link highlights the saved print record in **ID Tasks**. Imported releases link between the two history tables.

After saving **Sky Blue – Ready to print**, open **My Tasks → ID Queue** to see the IDs you marked ready. Saving **Yellow – Printed** credits the printer in **Completed Tasks**. **View Details** opens the student, contact, print and release information available for each ID. Google Sheets details use the connected spreadsheet without changing the active tab. If the sheet is disconnected or the original row cannot be verified, the dialog shows the saved status record.

All ID Queue roles can hover over a row or focus a data cell to see who changed its print status, their current role and the time of the change. Press **Escape** to dismiss the tooltip. The local request queue also identifies assigned staff and supervisors. The Google roster shares print history across registration windows that use the same campus, spreadsheet and worksheet tab. A name appears only when the student number is unique and the saved change matches the current status. Rows without a verified change show a message instead.

Existing print records keep their original registration window. New records use the shared worksheet identity. When rolling back the editor, retain the shared history lookup so newer records stay visible. To restore the previous editing permissions, restore the previous `GoogleIdAccess::EDIT_GROUPS` list and clear any cached routes.

The portal writes the selected fills and STATUS together, using an existing STATUS or ID STATUS heading or adding STATUS after the last used column within A–Z. Use a unique student number per campus and worksheet. Only portal edits made with Google editing enabled receive staff credit. Changing the color back to sky blue removes the current Printed task and preserves the change log. Changes made directly in Google Sheets do not create portal tasks.

On the local queue, Ready to print corresponds to Verified. Normal permissions, payment checks and status order still apply. Printing appears under **My Tasks → Completed Tasks** for the staff member who printed the ID. Printing never confirms consent or release. Record handover separately.

**Optional monitoring**

1. Connect Google from ID Queue as above. Alternatively, for monitoring alone, enable the Google Forms API and create a dedicated service account and share only the intended forms with its email as a collaborator. Keep its JSON key outside the web root and repository, readable only by the PHP service account. Set `GOOGLE_FORMS_CREDENTIALS` to its absolute file path in the server environment or private settings. Google sign-in remains separate.
2. In the same campus window, paste the Google Forms editor URL or its ID between `/d/` and `/edit` into **Form ID for response monitoring**. Only the ID is saved. Keep the published responder URL in the first field.
3. Select **Refresh responses** as a director or Super Staff member. Compare the total and latest submission with Google's Responses tab. The [Forms responses API](https://developers.google.com/workspace/forms/api/reference/rest/v1/forms.responses/list) is called on demand with read-only access. Only timestamps are requested. The saved summary covers the whole form, so use a separate form per window for separate totals. A failed refresh preserves the previous snapshot.

**My Tasks → Completed Tasks → ID Tasks** lists completed ID requests and your imported releases. Choose **All ID Tasks**, **By Week** or **By Month**, then optionally search. The main Completed Tasks printout excludes these IDs. Lost-ID replacements remain separate.

**Import released IDs** inside **ID Tasks**. ICT Staff, ID Staff, IT Officers, Information System Analysts and Technical Staff can choose **Import completed IDs**. Select the campus window, including a closed window for historical records. Files can be up to 1 MB. Keep student and phone numbers as text to preserve leading zeros.

- Upload **printedID.xlsx** directly with the original headings on row 1. Excel supports one worksheet, columns A–Z, and up to 2,500 data rows. Import each campus separately using the corresponding window. Enter the actual handover time in Manila time. If times differ, add a `released_at` column with individual times or separate the groups. Add `received_by` if someone else collected an ID. Missing year and section are marked “Not provided”. The import skips other campuses, existing records, invalid rows and duplicates. Review the row numbers after upload. Correct misspelled campus names and split combined names before retrying. Photos, signature paths, birthdays, emergency contacts, addresses and QR codes are ignored.
- Alternatively, download the template and save as UTF-8 CSV (250 rows) or XLSX. Keep all headings. Middle name and email can be empty. Enter `released_at` as `YYYY-MM-DD HH:MM:SS` in Manila time, from the campus release date through now. Any invalid row or duplicate campus student number rejects the entire template.

Confirm consent and handover before importing. Each accepted row creates a student, a completed ID record credited to the uploader, and a release log. Imports appear in Completed Tasks and ID Tasks only. Earlier self-assigned releases marked as CSV or XLSX imports are also excluded from All Tasks and ID Queue. Regular ID requests and replacements keep their existing workflow.

Run the `CreateCompletedIdRecords` migration before updating the importer. It adds `completed_id_records` without rewriting existing requests. To roll back, restore the previous application files and retain this table and the status logs. The migration refuses to drop a populated history table.

To roll back, back up the database, restore the prior application code and roll back the registration migration to the previous batch with `php spark migrate:rollback -b <previous-batch>` if it is the only new migration. This removes Google link settings and totals. Imported ID records remain in the normal tables.

## Role dashboards

After password or Google sign-in, clients land at `/client/dashboard` and staff land at `/staff/dashboard`, including when they started from another protected page. The **Dashboard** navigation link returns to the overview from any signed-in page. Clients see their own requests. ICT Directors, Triads, and Super Staff see service queue summaries. The other staff roles see their own assignments, including supervisor assignments for the ICT and MIS chiefs. Each dashboard shows open and closed requests, recent status, and unread notifications.

## Support Chat and portal search

The signed-in search bar searches repair requests, institutional email requests, password-reset tickets, Campus ID registrations, and replacement requests directly in the application database. Clients search their own requests; regular staff search assigned work; supervisors search their supervised staff's work and eligible low-risk queue records; ICT Directors, Triads, and superstaff can search broader queues. Search results link to the matching page with the record highlighted. Internal search terms and record data are not sent to Gemini.

Support Chat is available to signed-in and public visitors. Responses are grounded only in the portal's FAQ knowledge catalog; questions outside that system information receive a notice instead of a general-knowledge answer. It does not access account records or perform portal actions. Chat messages, recent conversation history, and the FAQ catalog are sent to Google Gemini, so users should not enter passwords or sensitive personal information. Requests are rate limited.

Set `GEMINI_API_KEY` in the server's ignored `.env` file; never place the key in browser code or commit it. Support Chat automatically tries Gemini 2.5 Flash, then Gemini 2.5 Flash-Lite when the first model is unavailable, rate-limited, or temporarily failing. Configure their order with `GEMINI_MODELS`; only these supported Gemini 2.5 free-tier models are accepted. The older `GEMINI_MODEL` setting remains supported as the first-choice model when `GEMINI_MODELS` is unset. Google currently limits Gemini 2.5 API access to projects that have actively used those models before, and free-tier availability and quotas can change; check Google's [Gemini API pricing](https://ai.google.dev/gemini-api/docs/pricing) and [deprecation notes](https://ai.google.dev/gemini-api/docs/deprecations) before deployment. Gemini 2.0 API models were shut down on June 1, 2026.

## Docker

Docker Compose starts the app on Apache/PHP 8.2, a persistent MySQL 8.4 database, and a long-running email queue worker:

1. For a fresh install, start the database and app with `docker compose up --build -d db app`.
2. Run `docker compose exec app php spark migrate --all` and `docker compose exec app php spark db:seed IctFoundationSeeder`.
3. Start the email worker with `docker compose up -d email-worker`, then open `http://localhost:8080`.
4. Create the first ICT Director account with `docker compose exec app php spark shield:user create -n ict-director -e ict-director@your-school.edu -g ict_director`.

After migrations are applied, regular deployments can use `docker compose up --build -d`; the worker starts automatically and restarts if it exits.

Compose uses development-only database credentials by default. If present, the root `.env` file is passed to the app container for settings such as email and Google sign-in, but is not copied into the image; Compose's database and URL settings take precedence. Before exposing the app beyond a local machine, set `MYSQL_PASSWORD`, `MYSQL_ROOT_PASSWORD`, `APP_BASE_URL`, and `CI_ENVIRONMENT` in the Compose `.env` file to secure values and the correct URL. Uploaded and private files are stored in the `writable` volume; database data is stored in `mysql_data`. Stop the containers with `docker compose down`; add `--volumes` only when intentionally deleting their persistent data.

## Google sign-in

Composer keeps only the `Oauth2` service from Google's generated API clients. Run `composer dump-autoload -o` to trim an existing installation. To add another API, add its exact service directory name to `extra.google/apiclient-services` in `composer.json`, refresh the lock with `composer update --lock --no-install`, then run `composer reinstall google/apiclient-services --prefer-dist`. To restore all services, remove the cleanup hook and allowlist before running those same two commands.

Set `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, and `GOOGLE_REDIRECT_URI` in `.env`, then add that exact URI under the OAuth client's authorized redirect URIs in Google Cloud Console. For the default local configuration, use `http://localhost/ict/public/index.php/auth/google/callback`. In production, set it to the deployed HTTPS URL for `site_url('auth/google/callback')`, including any configured subdirectory or index path. Run `php spark migrate --all` to add the unique, nullable `users.google_id` column and the persistent ID Queue Google connection table.

ID Queue Google connections remain available to that staff account after portal sign-out. The refresh credential is encrypted at rest; use **Disconnect Google** in ID Queue to remove it. Preserve `writable/private/encryption.key` alongside the database during deployments and backups so existing credentials remain decryptable.

Google sign-in accepts only verified `@sksu.edu.ph` accounts that match an existing, active portal account. Staff accounts remain ICT Director-managed. A first public request automatically creates a client account with only the `requester` role; the requester must sign in with the matching verified SKSU Google account to view their request history and notifications. Client accounts use a random undisclosed password rather than a shared default password.

On shared hosting, set `CI_ENVIRONMENT=production` and `app.baseURL` to the canonical HTTPS URL where `public/` is served. Production mode disables debug output and enables insecure-request upgrades. The InfinityFree package serves from the domain root; upload its contents directly to `htdocs`, not `htdocs/public`, and browse to the domain without `/public`. For other source-tree deployments still using `/public/index.php`, the app derives that `/public/` prefix automatically. Upload the tracked `writable/cache/index.html` so the cache directory is present, and ensure PHP can write to both `writable/cache` and `writable/session` in the hosting file manager. Session-backed CSRF requires the session directory to be writable. Keep `app.indexPage` as `index.php` when the host requires it; application route links use `site_url()` to honor this setting. Do not make writable directories world-writable (`777`).

Select2 and SweetAlert are progressive enhancements: native selects and browser alert/confirmation dialogs remain available if their external CDN scripts cannot load.

Public request forms collect an SKSU institutional email and automatically associate the submitted request with its client account. Clients can see only their own requests at `/client/requests`, submit further requests from its form modal, and review status notifications at `/client/notifications`. Public routes also include `/register/{token}`, `/track`, `/reset-request`, `/replacement-request`, `/institutional-email-request`, and `/repair-request`. Staff routes begin at `/staff`. Institutional accounts are imported as a student-number CSV or XLSX roster for one selected campus and section; every listed student must already be registered in that same campus and section.

Photos are deliberately saved beneath `writable/private/`, never under `public/`. Configure SMTP before enabling any email notices. The repair form uses a print stylesheet instead of Dompdf because the currently available Dompdf release is blocked by Composer security advisories.

Task assignment, routing, and status-change email notifications are queued so SMTP delivery does not block the user's request. The queue only delivers when its worker is running: Docker Compose starts the persistent `email-worker` service, and non-Docker deployments must run a worker after applying `php spark migrate --all`. On Windows/XAMPP, install and start the auto-launching worker with `powershell -ExecutionPolicy Bypass -File .\scripts\install-email-worker-task.ps1`; it runs at the current user's logon and restarts if the worker exits. Remove it with the same command plus `-Unregister`. On Linux, replace `/path/to/ict` in `deploy/cron/email-notifications` and install the entry with `crontab`; it processes up to 25 messages each minute. Failed deliveries retry automatically with backoff; inspect `email_notification_queue` rows marked `failed` and the application logs when troubleshooting.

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

### Request types and recovery

Run `php spark migrate` before deploying the updated Submit Request page. ICT directors can rename built-in forms and add custom services under **Request Types**. Custom services use the ICT Service Request queue. Archived names remain reserved.

New types automatically appear as filter tabs on **Repairs**, **My Requests**, **My Tasks**, **Visible Requests** and **Request supervision** when those pages load. Counts include only records visible to the signed-in user. Choose **View records** beside a custom type or select its tab in **Repairs**. Choose **Add Request** to enter the same custom questions as on Submit Request. Staff entries are assigned to the staff member who creates them. Public submissions appear in the requester's **My Requests**. Choose **View** on a record to read its answers.

Renaming a type keeps its records together and preserves the submitted name. Archived types stop accepting new entries. Archiving a type removes its tab and keeps previous records under the standard ICT service tab. Restoring the type brings its tab back. The migration links older entries with saved custom answers and a matching catalog name. Unmatched entries and older entries without answers remain in the full queue.

Choose **New request type** to open the dialog. Enter a name and choose **Add field** for each additional question. Choose short text, long text, number, date, email, dropdown, single choice or multiple choice. Enter one option per line for choice fields. You can mark questions required, reorder them and remove them. Choose **Add request type** to save up to 20 questions with up to 30 options each. Expand **Custom fields** on an existing service to edit its questions. Contact details, description, priority and schedule stay on the standard form.

Submitted answers retain their original question labels in Repairs, My Tasks, My Requests and the printable service request. Editing a form affects future submissions. If a form changes while someone is filling it out, the portal asks them to review the updated questions.

As ICT Director, choose **Delete** or **Archive selected** to move requests to the **Recycle Bin** for that queue. Choose **Restore** there to return a record with its original status and history. The ID queue includes replacements. An active replacement cannot be restored while another is active for the same student. The Institutional accounts bin also lists individual accounts and batches. Restoring a batch makes its retained source file and child accounts available again.

In **Staff accounts**, the ICT Director can choose **Delete** to block sign-in and move another staff account to the **Recycle Bin**. The email stays reserved. **Restore** returns the account with its previous active or inactive status, roles, campus, supervisor, assignments and history. Remember-me tokens are revoked. Restore archived accounts before rolling back to a version without this bin.

Before rollback, back up `request_types` and `repair_requests` and revert the matching application changes. Rolling back `LinkCustomRequestTypes` removes the type links but retains submitted names and answers. Rolling back `AddCustomRequestFields` drops `request_types.form_fields` and `repair_requests.custom_answers`, including stored answers. Rolling back the earlier `CreateRequestTypes` migration drops the entire catalog.
