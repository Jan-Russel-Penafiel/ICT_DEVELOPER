# System User and Administrator Manual
## SKSU-IOMS / ICT Service Portal

**Document Version:** 1.0  
**Date:** December 10, 2026  
**System Name:** SKSU-IOMS Service Portal (ICT Service Portal)  
**Institution:** Sultan Kudarat State University (SKSU) — Office of Information and Communications Technology  

---

## Table of Contents

1. [System Overview & Quick Navigation Guide](#1-system-overview--quick-navigation-guide)
   - [1.1 Portal Entry Points](#11-portal-entry-points)
   - [1.2 Reference Number Prefix Guide](#12-reference-number-prefix-guide)
   - [1.3 Role & Menu Quick Reference](#13-role--menu-quick-reference)
2. [Public Requester & SKSU Client Manual](#2-public-requester--sksu-client-manual)
   - [2.1 Submitting a Campus ID Registration](#21-submitting-a-campus-id-registration)
   - [2.2 Submitting an ICT Service / Hardware Repair Request](#22-submitting-an-ict-service--hardware-repair-request)
   - [2.3 Submitting an Institutional Email Repair Request](#23-submitting-an-institutional-email-repair-request)
   - [2.4 Submitting a Password Reset Request](#24-submitting-a-password-reset-request)
   - [2.5 Submitting a Lost-ID Replacement Request](#25-submitting-a-lost-id-replacement-request)
   - [2.6 Checking Request Status (Public Tracker)](#26-checking-request-status-public-tracker)
   - [2.7 Signing In & Using the Client Workspace (`@sksu.edu.ph`)](#27-signing-in--using-the-client-workspace-sksueduph)
3. [Campus Office Staff Manual (Registrar & Cashier)](#3-campus-office-staff-manual-registrar--cashier)
   - [3.1 Campus Registrar Operations](#31-campus-registrar-operations)
   - [3.2 Campus Cashier Operations](#32-campus-cashier-operations)
4. [Supervision, Triage & Executive Manual](#4-supervision-triage--executive-manual)
   - [4.1 Triads (ICT In-Charge) — Request Supervision & Risk Triage](#41-triads-ict-in-charge--request-supervision--risk-triage)
   - [4.2 Department Chiefs (`Chief - ICT` / `Chief - MIS`) & Super Staff — `My Staff` Management](#42-department-chiefs-chief---ict--chief---mis--super-staff--my-staff-management)
   - [4.3 ICT Director — Dashboard, Tasks Monitoring & Accomplished Reports](#43-ict-director--dashboard-tasks-monitoring--accomplished-reports)
5. [ICT Operational & Technical Staff Manual](#5-ict-operational--technical-staff-manual)
   - [5.1 Working in `My Tasks` (Assigned Tasks, Self-Claiming & Peer Rerouting)](#51-working-in-my-tasks-assigned-tasks-self-claiming--peer-rerouting)
   - [5.2 Managing Campus ID Registration Cycles (`ID registration`)](#52-managing-campus-id-registration-cycles-id-registration)
   - [5.3 Processing the Campus ID Queue & Production Export (`ID queue`)](#53-processing-the-campus-id-queue--production-export-id-queue)
   - [5.4 Preparing Institutional Account Batches & Email Repairs (`Accounts`)](#54-preparing-institutional-account-batches--email-repairs-accounts)
   - [5.5 Processing Password Reset Tickets (`Resets`)](#55-processing-password-reset-tickets-resets)
   - [5.6 Processing ICT Service & Hardware Repairs (`Repairs`)](#56-processing-ict-service--hardware-repairs-repairs)
   - [5.7 Using Search, Filter Bars, Printing, Bulk Actions & Notifications](#57-using-search-filter-bars-printing-bulk-actions--notifications)
6. [System Administrator & Deployment Manual](#6-system-administrator--deployment-manual)
   - [6.1 Standard Server Installation (XAMPP / Apache + MySQL)](#61-standard-server-installation-xampp--apache--mysql)
   - [6.2 Docker Compose Deployment](#62-docker-compose-deployment)
   - [6.3 Shared Hosting & Multi-Node Nginx Load Balancing](#63-shared-hosting--multi-node-nginx-load-balancing)
   - [6.4 Configuring Google OAuth 2.0 (`@sksu.edu.ph`)](#64-configuring-google-oauth-20-sksueduph)
   - [6.5 Configuring SMTP & Running the Background Email Worker](#65-configuring-smtp--running-the-background-email-worker)
   - [6.6 Managing Staff Accounts, Roles, Campuses & Supervisors](#66-managing-staff-accounts-roles-campuses--supervisors)
   - [6.7 System Settings & Audit Activity Logs](#67-system-settings--audit-activity-logs)
   - [6.8 CLI (`php spark`) Reference & Troubleshooting Guide](#68-cli-php-spark-reference--troubleshooting-guide)

---

## 1. System Overview & Quick Navigation Guide

The **SKSU-IOMS Service Portal** unifies ICT transactions across all seven Sultan Kudarat State University campuses (`ACCESS`, `Isulan`, `Tacurong`, `Kalamansig`, `Bagumbayan`, `Palimbang`, and `Lutayan`).

### 1.1 Portal Entry Points

| Page | Path | Who Can Access |
| :--- | :--- | :--- |
| **Landing Page** | `/` | Everyone (Public) |
| **Submit / Track Request Hub** | `/id` | Everyone (Public & Signed-In Clients) |
| **Campus ID Registration Link** | `/register/{token}` | Students during an open campus cycle |
| **Standalone Request Tracker** | `/track` | Everyone with a valid reference number |
| **Account Sign-In** | `/login` | Staff (Email/Password or Google) & SKSU Clients (Google) |
| **Client Workspace** | `/client/requests` | Signed-in `@sksu.edu.ph` Clients (`requester`) |
| **Staff Workspace** | `/staff` | Authorized University Staff, Chiefs, Triads, Director, Admins |

### 1.2 Reference Number Prefix Guide

Every request or receipt receives a unique reference code. Keep this code for status checks and follow-ups:

- `ID-YYMMDD-...` — **New Campus ID Registration**
- `IDR-YYMMDD-...` — **Lost-ID Replacement Request**
- `SRF-YYMMDD-...` — **ICT Service / Hardware Repair Request**
- `IER-YYMMDD-...` — **Institutional Email Repair Request**
- `RST-YYMMDD-...` — **Password Reset Request**
- `OR-YYYYMMDD-...` — **Official Receipt** (recorded by Campus Cashier for Lost-ID Replacement)

### 1.3 Role & Menu Quick Reference

Once signed in, the top navigation bar adapts automatically to your assigned role:

- **Client (`requester`):** `My Requests`, `Submit Request`, `Notifications`
- **Triads (`triads`):** `Request Supervision`, `Notifications`, Account Menu &rarr; `Activity Logs`
- **ICT Director (`ict_director`):** `Overview`, `Accomplished Reports`, `Tasks Monitoring`, `Staff Accounts`, `Notifications`, Account Menu &rarr; `Activity Logs`
- **Department Chiefs (`chief_ict`, `chief_mis`):** `Overview`, `ID queue`, `Replacement`, `ID registration`, `Accounts`, `Resets`, `Repairs`, `My Tasks`, `Notifications`, `My Staff`, Account Menu &rarr; `Activity Logs`
- **Super Staff (`superstaff`):** `Overview`, `ID registration`, `My Staff`, `Notifications`, Account Menu &rarr; `Activity Logs`
- **ICT Staff (`ict`) / Technical & ID Staff:** `Overview`, permitted service queues (`ID queue`, `Replacement`, `Accounts`, `Resets`, `Repairs`), `My Tasks`, `Notifications`, Account Menu &rarr; `My Activity`
- **Campus Registrar (`registrar`):** `Overview`, `ID queue` (campus release queue), `Notifications`, Account Menu &rarr; `My Activity`
- **Campus Cashier (`cashier`):** `Overview`, `Replacement` (campus payment queue), `Notifications`, Account Menu &rarr; `My Activity`
- **Administrator (`admin`, `superadmin`):** All operational menus + `Staff users`, Account Menu &rarr; `Activity Logs` & `Settings`

---

## 2. Public Requester & SKSU Client Manual

> [!IMPORTANT]
> **SKSU Institutional Email Requirement:** Every public request form requires a valid **`@sksu.edu.ph`** email address.
> - **First-time requester:** Submitting your first request automatically creates your **Client Account**. You can then sign in anytime using **Sign in with Google** with that `@sksu.edu.ph` account.
> - **Returning requester:** If an account already exists for your `@sksu.edu.ph` email, sign in with your SKSU Google account first before submitting additional requests.

### 2.1 Submitting a Campus ID Registration

1. Open `/id` and select **Campus ID registration** from the **Request type** dropdown (or scan the QR code provided by your Campus Registrar to open `/register/{token}` directly).
2. Click **Register &rarr;** next to your campus's active school-year registration link. *(Note: Links only appear while the registration window is open.)*
3. Complete all required fields:
   - **Institutional Email** (`@sksu.edu.ph`)
   - **Student Number** *(must not already have a registration in your campus)*
   - **First Name**, **Middle Name** *(optional)*, **Last Name**
   - **Program / Strand**, **Year Level**, and **Section**
   - **Contact Number** and optional **Personal Email**
   - **ID Photo** *(optional if collected separately; must be a `.jpg` or `.png` file under **5 MB**)*
4. Read the Privacy Notice, check the **Consent** box, and click **Submit**.
5. Save your generated `ID-...` reference number.

### 2.2 Submitting an ICT Service / Hardware Repair Request

1. Go to `/id` and choose **ICT Service Request** (or visit `/repair-request`).
2. Fill in:
   - **Office / Unit**, **Client Name**, **Contact Number**, and **Institutional Email** (`@sksu.edu.ph`).
   - **Type of Service:** Check at least one category (**Network**, **Hardware**, **Software**, **IT Assistance**, or **Others** — if *Others* is checked, type the specific service needed).
   - **Description of Service Requirements** (up to 2,000 characters).
   - Optional: Check **Mark as PRIORITY** and/or enter a **Preferred Schedule** (e.g., *Monday morning*).
3. Click **Submit request**.
4. **Print Your Service Request Form:** If you submitted without being signed in, the portal opens the print-ready **Service Request Form** (`/repair-request/{reference}/print`). Press `Ctrl+P` (or click Print) to print a physical copy to accompany hardware brought to the ICT Office.

### 2.3 Submitting an Institutional Email Repair Request

1. Go to `/id` and choose **Institutional email repair**.
2. Enter your **Office / Unit**, **Client Name**, **Contact Number**, **Institutional Email for your account** (`@sksu.edu.ph`), the **Institutional email address** experiencing the issue, and **Describe the error or problem**.
3. Optionally mark as **PRIORITY** or specify a **Preferred Schedule**, then click **Submit request**.
4. Keep your `IER-...` reference number.

### 2.4 Submitting a Password Reset Request

1. Go to `/id` and choose **Password reset request** (or visit `/reset-request`).
2. Enter your **Student number**, **Name**, **Email or mobile number** (for contact verification), and **Institutional Email** (`@sksu.edu.ph`).
3. Click **Request reset** and keep your `RST-...` reference number.
4. *Note:* ICT staff will verify your identity before resetting credentials.

### 2.5 Submitting a Lost-ID Replacement Request

1. Go to `/id` and choose **Lost-ID replacement request**.
2. Select your **Campus**, enter your registered **Student number**, and provide your **Institutional Email** (`@sksu.edu.ph`).
3. Click **Submit** and keep your `IDR-...` reference number.
4. Proceed to your **Campus Cashier** to pay the replacement fee so your ticket can move to `paid` and enter the ICT printing queue. *(Only one active replacement request is allowed per student at a time.)*

### 2.6 Checking Request Status (Public Tracker)

1. Go to `/id` and select **Request tracking** (or open `/track`).
2. Paste your exact reference number (`ID-...`, `IDR-...`, `SRF-...`, `IER-...`, or `RST-...`) and click **Track**.
3. View your current status chip, campus/office summary, and chronological status history.

### 2.7 Signing In & Using the Client Workspace (`@sksu.edu.ph`)

1. Click **Account sign in** (`/login`) in the top navigation bar.
2. Click **Sign in with Google** and select your verified `@sksu.edu.ph` Google account.
3. You are taken to **My Requests** (`/client/requests`), where you can:
   - Filter all your historical requests by type.
   - See current status, risk classification, and the assigned ICT staff member or supervisor.
   - Click **Submit Request** to lodge a new request with your details pre-filled automatically.
   - Open **Notifications** (`/client/notifications`) to read status updates and mark alerts as read.

---

## 3. Campus Office Staff Manual (Registrar & Cashier)

### 3.1 Campus Registrar Operations

Registrar accounts are scoped strictly to their assigned campus.

#### A. Downloading Your Campus Registration QR Code
1. Obtain the registration link ID or ask an Administrator to publish your campus registration cycle.
2. Open `/staff/links/{id}/qr` (for links belonging to your campus) to display/save the `600x600` PNG QR code for posting on campus bulletin boards or orientation materials.

#### B. Releasing Printed Campus IDs
1. Sign in and click **ID queue** (`/staff/ids`). You will see printed IDs ready for release at your campus.
2. Verify that today's date is **on or after** the scheduled **Release Date** for that registration batch. *(The system blocks early release for new ID registrations.)*
3. In the row's status form:
   - Select **`released`**.
   - Type the **Receiver Name** (full name of the person receiving the physical ID card — mandatory).
   - Submit the update.
4. To release multiple printed IDs to a single authorized batch representative, select the checkboxes, choose **Bulk Action &rarr; Status: Released**, enter the **Receiver Name**, and click **Apply**.

### 3.2 Campus Cashier Operations

Cashier accounts are scoped strictly to their assigned campus.

#### A. Marking an Online Lost-ID Replacement Request as Paid
1. Sign in and click **Replacement** (`/staff/replacements`).
2. Locate the student's `submitted` replacement request using the search box.
3. Click **Mark Paid** (or select multiple requests and use **Bulk Action &rarr; Mark Paid**).
4. The system automatically transitions the ticket to **`paid`**, timestamps `paid_at`, and generates an Official Receipt number (`OR-YYYYMMDD-...`), moving the ID into ICT's printing queue.

#### B. Recording a Walk-In Replacement Payment
1. On the **Replacement** page (`/staff/replacements`), open the **Record Replacement Payment** form/modal.
2. Enter the student's **Student Number** (must be registered in your campus) and submit.
3. If the student already filed an online replacement request, it is updated to `paid`; otherwise, a new `paid` replacement ticket (`IDR-...`) is created automatically.

#### C. Editing an OR Number & Printing an Official Receipt
1. To align the portal's auto-generated OR code with a pre-numbered physical receipt booklet, click **Edit** on the replacement row, update the **OR Number**, and save.
2. Click **Print Receipt** (`/staff/replacements/{id}/receipt`) and press `Ctrl+P` to print the Official Receipt.

---

## 4. Supervision, Triage & Executive Manual

### 4.1 Triads (ICT In-Charge) — Request Supervision & Risk Triage

Every newly submitted public request notifies active **Triads** accounts and lands in the **Request Supervision** workspace (`/staff/triads/requests`).

1. Sign in with a `triads` account (you are automatically directed to **Request Supervision**).
2. Switch between the five queue tabs (**ID Requests**, **Replacements**, **Password Resets**, **Service Requests**, **Institutional Email Repairs**).
3. For an individual ticket, click **Assign / Triage**:
   - **Option A — Mark as Low Risk:** Select **Low Risk** and confirm. No individual staff member is forced onto the ticket; instead, it becomes visible in the **Visible Requests** pool so available ICT staff can self-claim (`Take Task`) it.
   - **Option B — Mark as High Risk & Route to Supervisor:** Select **High Risk**, choose an active **Chief - ICT**, **Chief - MIS**, or **Superuser/Admin**, enter optional supervision notes (up to 1,000 characters), and submit. The selected supervisor receives an immediate in-app and email alert.
4. **Bulk Supervision Assignment:** Check 1 to 100 pending tickets in the active table, select **Low Risk** or **High Risk** (+ target supervisor and notes) in the bulk assignment bar, and apply in one click.
5. *Important Rule:* Once a staff member has begun work and changed a request's status, the supervisor assignment is locked and cannot be reassigned.

### 4.2 Department Chiefs (`Chief - ICT` / `Chief - MIS`) & Super Staff — `My Staff` Management

- **`chief_ict`** manages the **MIT** (Information Communication Technology) department.
- **`chief_mis`** manages the **MIS** (Management Information System) department.
- **`superstaff`** and **`ict_director`** can view and manage **both** MIT and MIS departments.

#### Managing Your Department Roster (`/staff/my-staff`)
1. Open **My Staff** from the navigation bar.
2. **Add an Existing Account:** Click **Add Staff**, pick an unassigned user holding the `ict` or `id_staff` role, select your department (`MIT` or `MIS`), and confirm.
3. **Create a New Staff Account:** Click **Create Staff Account**, enter `Username` (3–50 chars), `Email`, `Password` (minimum 8 chars), `Role` (`ICT Staff` or `ID Staff`), and `Department`, then submit. The new user is automatically assigned under you as their supervisor.
4. **Inspect Staff Workload:** Click **View Details** on any staff card/row to view their active vs. completed task counts and 5 most recent assignments.
5. **Remove Staff from Department:** Click **Remove** on a staff member. *(Safety check: A staff member with active/uncompleted tasks cannot be removed until their active tasks are completed or rerouted.)*
6. **Executing High-Risk Requests:** High-Risk requests routed directly to a Department Chief by Triads appear in the Chief's **My Tasks** workspace and can be updated directly by that assigned Chief.

### 4.3 ICT Director — Dashboard, Tasks Monitoring & Accomplished Reports

1. **Overview (`/staff`):** Review the multi-campus SVG comparison chart (Students vs. ID Requests vs. Institutional Accounts across all 7 campuses) and live queue counters.
2. **Tasks Monitoring (`/staff/tasks-monitoring`):**
   - Monitor university-wide workload across all assigned staff.
   - Filter by **Staff Member** tab, **Status** (`Active`, `Completed`, `All`), **Month**, and **Year**.
3. **Accomplished Reports (`/staff/accomplished-reports`):**
   - Review all completed/resolved tasks grouped by staff member, including assignment origin, completion timestamps, and total accomplished counts.
   - Press `Ctrl+P` to print clean hardcopy accomplishment tables with the SKSU letterhead.

---

## 5. ICT Operational & Technical Staff Manual

### 5.1 Working in `My Tasks` (Assigned Tasks, Self-Claiming & Peer Rerouting)

Open **My Tasks** (`/staff/my-task`) to manage your daily workload.

#### A. Viewing & Filtering Your Assigned Tasks
- Use the top category tabs (**All**, **ICT Service**, **Institutional Email**, **ID Request**, **ID Replacement**, **Password Reset**, **Completed**) and date filters (**All**, **Weekly**, **Monthly**) to focus on specific tickets.
- Click **View Details** on any task to inspect full client metadata and **Routing History**.

#### B. Claiming an Unassigned Low-Risk Request (`Take Task`)
1. In **My Tasks**, switch to the **Visible Requests** view (`/staff/my-task?view=visible`). *(Available to operational staff; displays requests marked **Low Risk** by Triads.)*
2. Filter by request type if needed, locate an unassigned ticket, and click **Take Task**.
3. The ticket is immediately assigned to you (and automatically marked **`received`** for repair and institutional email requests so you can start working right away).

#### C. Rerouting a Task to a Colleague (`Route Task`)
If a task requires another specialist on your team:
1. Click **Route** on an active (non-completed/non-closed) task assigned to you.
2. Select an active colleague who reports to the **same supervisor** as you. *(Note: Your account must have an assigned supervisor in order to reroute tasks.)*
3. Enter clear **Routing Notes** (required, up to 1,000 characters) explaining work done so far and why it is being passed.
4. Submit. Your colleague receives an in-app and email notification, and the handoff is permanently recorded in the task's routing history.

### 5.2 Managing Campus ID Registration Cycles (`ID registration`)

*(Accessible to `admin` and `superstaff` for creation; `admin` for editing/archiving.)*
1. Go to **ID registration** (`/staff/links`).
2. Click **Create Link** and provide:
   - **Campus**
   - **School Year** *(typing a 4-digit year such as `2026` automatically formats to `2026 - 2027`)*
   - **Opens At** and **Closes At** date/time *(Closing time must be strictly after Opening time)*
   - **Release Date** *(earliest date Registrars can mark new IDs from this batch as `released`)*
3. Once `Closes At` passes, the link automatically becomes **Inactive** and stops accepting public submissions.

### 5.3 Processing the Campus ID Queue & Production Export (`ID queue`)

1. Open **ID queue** (`/staff/ids`).
2. Review submitted student details and photo:
   - If accurate: Transition status `submitted` &rarr; **`verified`**.
   - If student entered a typo or unusable details: Transition `submitted` &rarr; **`needs_correction`** (or click **Edit** as `admin`/`ict` to fix demographic fields), or **`rejected`**.
3. **Export for Card Printing:** Click **Export CSV** (`/staff/ids/export`) as `admin` or `ict` to download `id-production.csv` containing all `verified` and `printed` ID rows.
4. After printing the PVC cards, transition `verified` (or `paid` for replacements) &rarr; **`printed`**. Campus Registrars can then release the cards on or after the release date.

### 5.4 Preparing Institutional Account Batches & Email Repairs (`Accounts`)

Open **Accounts** (`/staff/accounts`) to manage student institutional accounts and institutional email repair tickets.

#### A. Importing a Section Roster Batch (`.csv` or `.xlsx`)
1. Download the official template first (**Download XLSX Template** or **Download CSV Template**). The file must contain a `student_no` column header.
2. Ensure every student listed in the file is **already registered** in the portal under the target **Campus** and **Section** (maximum **500 students** and **10 MB** per file; no duplicate student numbers; no students who already have an institutional account).
3. Select the **Campus**, choose the **Section**, attach your `.csv` or `.xlsx` roster, and click **Import**.
4. The system generates institutional emails (`firstnamelastname@sksu.edu.ph`) under `/Students/{campus_id}`.
5. Click **Export CSV** on the created batch to download the **Google Workspace Bulk Upload CSV** (`First Name, Last Name, Email Address, Password, Org Unit Path, Change Password at Next Sign-In = TRUE`).

#### B. Creating an Individual Student Account
1. Use the **Create Individual Account** form on `/staff/accounts`.
2. Select the registered **Student**, enter the **Org Unit Path** (e.g., `/Students/ACCESS`), and enter a **Default Password**.
3. Submitting saves the account record and immediately downloads the ready-to-import 1-user Google Workspace CSV.

#### C. Processing Institutional Email Repair Requests
- On `/staff/accounts`, review assigned `IER-...` tickets:
  - Mark **`received`** when starting investigation.
  - Mark **`completed`** once resolved, or **`rejected`** (a rejection reason is mandatory).

### 5.5 Processing Password Reset Tickets (`Resets`)

1. Open **Resets** (`/staff/resets`).
2. Follow the strict verification sequence for assigned `RST-...` tickets:
   1. **`requested` &rarr; `verified`**: Contact/verify the student's identity first. Marking `verified` records your user ID as `verified_by`. (If verification fails, mark **`rejected`**.)
   2. **`verified` &rarr; `reset`**: Perform the password reset in Google Workspace / target system and update status to `reset`.
   3. **`reset` &rarr; `closed`**: Confirm delivery of reset instructions to the requester and close the ticket.

### 5.6 Processing ICT Service & Hardware Repairs (`Repairs`)

Open **Repairs** (`/staff/repairs`) to process `SRF-...` tickets through their 4-stage technical workflow:

1. **Stage 1 — Receive (`submitted` &rarr; `received`):** Click **Receive** when taking custody of the equipment or service ticket. *(Auto-completed if assigned/claimed at the staff stage.)*
2. **Stage 2 — Technical Diagnosis (`received` &rarr; `diagnosed`):** Click **Diagnosis** and record:
   - Whether the unit **Can Be Repaired** (`Yes` / `No`)
   - Applicable checkboxes: **Parts Replacement Needed**, **Repair Cost Exceeds 30%**, **Incompatible Software**
   - **Acquisition Cost** (optional decimal amount)
3. **Stage 3 — Technical Assessment (`diagnosed` &rarr; `assessed`):** Click **Assessment**, enter your technical findings/recommendations narrative, and save. Your staff ID and today's assessment date are stamped automatically.
4. **Stage 4 — Client Conforme (`assessed` &rarr; `completed`):** Upon returning equipment or completing service, click **Conforme**, record the **Client Name** acknowledging completion, and save.
5. **Rejecting or Printing:** If unserviceable or invalid prior to completion, click **Reject** and provide a mandatory reason. Use `/repair-request/{request_no}/print` at any point to print the updated official Service Request Form.

### 5.7 Using Search, Filter Bars, Printing, Bulk Actions & Notifications

- **Searchable Dropdowns & Filter Bars:** Dropdowns are enhanced with **Select2** type-ahead search; table toolbars provide live keyword filtering across visible rows.
- **Bulk Queue Actions:** Check the header checkbox (or individual rows, up to 100 items) in supported queues to perform bulk status changes, bulk `Mark Paid` (Replacements), or bulk `Archive` (Admins).
- **Clean Table Printing:** Press `Ctrl+P` on any staff queue or report page; navigation menus, filter bars, and action buttons are hidden automatically while an official university print header is applied.
- **Notifications Bell:** Watch the red unread counter on **Notifications** (`/staff/notifications`) for new assignments, peer reroutes, or staff status updates.

---

## 6. System Administrator & Deployment Manual

### 6.1 Standard Server Installation (XAMPP / Apache + MySQL)

#### Prerequisites
- **PHP 8.2+** with extensions: `intl`, `mbstring`, `gd` (FreeType + JPEG), `zip`, `xml`, `json`, `curl`, `mysqlnd` / `pdo_mysql` (plus `sqlite3` if running `composer test`).
- **MySQL 8.0 / 8.4+** and **Composer 2**.
- **Apache** with `mod_rewrite` enabled and `DocumentRoot` pointed to `public/`.

#### Step-by-Step Setup
1. **Configure `.env`:** Copy `env` to `.env` (or edit `.env`) and set:
   ```ini
   CI_ENVIRONMENT = production
   app.baseURL = 'https://ict.your-domain.edu.ph/'
   database.default.hostname = localhost
   database.default.database = ict
   database.default.username = your_db_user
   database.default.password = your_strong_db_password
   database.default.DBDriver = MySQLi
   ```
2. **Install Composer Dependencies:**
   ```powershell
   composer install --no-dev --optimize-autoloader
   ```
3. **Run Database Migrations & Foundation Seeder:**
   ```powershell
   php spark migrate --all
   php spark db:seed IctFoundationSeeder
   ```
   *(Seeds the 7 SKSU campuses and default settings: `replacement_fee = 100`, `release_offset_months = 1`, `email_domain = sksu.edu.ph`.)*
4. **Create the First Administrator Account:**
   ```powershell
   php spark shield:user create -n admin -e admin@sksu.edu.ph -g admin
   ```
5. **Verify Directory Permissions:** Ensure PHP can write to `writable/cache`, `writable/logs`, `writable/session`, `writable/uploads`, and `writable/private` **without** making them world-writable (`775` on Linux, never `777`).

### 6.2 Docker Compose Deployment

1. Review `.env` and set secure values for `MYSQL_PASSWORD`, `MYSQL_ROOT_PASSWORD`, `APP_BASE_URL`, and `CI_ENVIRONMENT` before exposing outside localhost.
2. Build and start the stack (`php:8.2-apache` + `mysql:8.4`):
   ```powershell
   docker compose up --build -d
   ```
3. Run migrations, foundation seed, and initial admin creation inside the `app` container:
   ```powershell
   docker compose exec app php spark migrate --all
   docker compose exec app php spark db:seed IctFoundationSeeder
   docker compose exec app php spark shield:user create -n admin -e admin@sksu.edu.ph -g admin
   ```
4. Access the portal at `http://localhost:8080`. Persistent files reside in the `writable` Docker volume and MySQL tables in `mysql_data`.

### 6.3 Shared Hosting & Multi-Node Nginx Load Balancing

- **Shared Hosting Notes:**
  - Upload `writable/cache/index.html` so the cache directory exists, and ensure `writable/cache` and `writable/session` are writable (required for session-backed CSRF).
  - If `public/` remains in the hosted URL or URL rewriting is restricted, include `/public/` in `app.baseURL` and keep `app.indexPage = 'index.php'`.
- **Multi-Node Nginx Load Balancing (`deploy/nginx/ict-load-balancer.conf.example`):**
  1. Run identical code and `.env` (including identical `encryption.key`) across all backend nodes.
  2. Switch session storage to MySQL on every node:
     ```ini
     session.driver = CodeIgniter\Session\Handlers\DatabaseHandler
     session.savePath = ci_sessions
     ```
  3. Configure exact load-balancer private IPs and HTTPS enforcement:
     ```ini
     app.proxyIPs = 10.0.0.10
     app.forceGlobalSecureRequests = true
     ```
  4. Mount a shared durable filesystem across all nodes at `writable/uploads` and `writable/private` so uploaded ID photos and batch rosters are accessible regardless of which node serves a request.

### 6.4 Configuring Google OAuth 2.0 (`@sksu.edu.ph`)

1. In **Google Cloud Console**, create an **OAuth 2.0 Web Application Client** restricted to your institution.
2. Add the exact callback URL under **Authorized redirect URIs**:
   - Local XAMPP example: `http://localhost/ict/public/index.php/auth/google/callback`
   - Production HTTPS example: `https://ict.sksu.edu.ph/auth/google/callback` *(match `site_url('auth/google/callback')`)*
3. Set the credentials in `.env`:
   ```ini
   GOOGLE_CLIENT_ID = 'your-client-id.apps.googleusercontent.com'
   GOOGLE_CLIENT_SECRET = 'your-client-secret'
   GOOGLE_REDIRECT_URI = 'https://ict.sksu.edu.ph/auth/google/callback'
   ```
4. Confirm migrations are up to date (`php spark migrate --all`) so `users.google_id` is present.

### 6.5 Configuring SMTP & Running the Background Email Worker

1. **Configure SMTP in `.env`:**
   ```ini
   email.fromEmail = 'sksuictsystem@sksu.edu.ph'
   email.fromName = 'SKSU ICT Service Portal'
   email.SMTPHost = 'smtp.gmail.com'
   email.SMTPUser = 'sksuictsystem@sksu.edu.ph'
   email.SMTPPass = 'your-16-char-app-password'
   email.SMTPPort = 587
   email.SMTPCrypto = 'tls'
   email.mailType = 'html'
   ```
2. **Verify SMTP from the Web UI:** Sign in as staff and open `/staff/email-test` or `/staff/email-diagnostics` to run connectivity checks and send a test message.
3. **Start the Background Queue Worker:**
   - **Windows / XAMPP (Auto-starting Scheduled Task):**
     ```powershell
     powershell -ExecutionPolicy Bypass -File .\scripts\install-email-worker-task.ps1
     ```
     *(Runs `scripts\run-email-worker.ps1` at user logon with `--watch` and restarts automatically if terminated. Add `-Unregister` to remove.)*
   - **Linux Cron (`deploy/cron/email-notifications`):**
     Update `/path/to/ict` in `deploy/cron/email-notifications` and install in `crontab` to run `php spark email:queue 25` every minute.
   - **Manual One-Off / Continuous CLI Execution:**
     ```powershell
     php spark email:queue 25
     php spark email:queue 25 --watch
     ```

### 6.6 Managing Staff Accounts, Roles, Campuses & Supervisors

1. Sign in as `admin`, `ict_director`, `chief_ict`, `chief_mis`, or `superstaff` and open **Staff users** / **Staff Accounts** (`/staff/users`).
2. Click **Create Staff Account** and supply:
   - **Full Name**, **Email**, and a strong **Password**
   - **Role Group** (e.g., `admin`, `ict_director`, `triads`, `chief_ict`, `chief_mis`, `superstaff`, `ict`, `id_staff`, `registrar`, `cashier`, etc.)
   - **Campus Assignment:** **Mandatory** for `registrar` and `cashier` accounts so their queues are isolated to their campus; optional for other roles.
   - **Supervisor:** Select an active `triads`, `chief_ict`, or `chief_mis` supervisor so operational staff can participate in team task rerouting.
3. **Safety Guardrail:** You cannot deactivate or change the role of the account you are currently signed in with; use a separate administrator account if administrative role changes are needed.

### 6.7 System Settings & Audit Activity Logs

- **Global Settings (`/staff/settings` — `admin` only):**
  - **Replacement Fee:** Default fee printed on replacement notices/receipts (e.g., `100`).
  - **Release Offset (Months):** Default scheduling offset for ID release cycles (e.g., `1`).
  - **Institutional Email Domain:** Domain appended when generating student institutional emails (e.g., `sksu.edu.ph`).
- **Activity Logs (`/staff/activity-logs`):**
  - Filter user actions by **Module**, **Action** (`viewed`, `submitted`, `updated`, `deleted`, `login`), **User**, **Date From / Date To**, or free-text **Search**.
  - Click **Export CSV** (`/staff/activity-logs/export`) to download filtered audit logs for compliance review.

### 6.8 CLI (`php spark`) Reference & Troubleshooting Guide

#### Useful CLI Commands
```powershell
# Apply all database migrations
php spark migrate --all

# Seed SKSU campuses and default settings
php spark db:seed IctFoundationSeeder

# Create a Shield staff account via CLI
php spark shield:user create -n <username> -e <email> -g <role_group>

# Inspect & manage RBAC roles and permissions
php spark rbac:manage list-roles
php spark rbac:manage list-permissions
php spark rbac:manage show-matrix
php spark rbac:manage user-info <user_id>
php spark rbac:manage assign-role <user_id> <role>
php spark rbac:manage remove-role <user_id> <role>

# Process queued email notifications
php spark email:queue 25
php spark email:queue 25 --watch
```

#### Common Troubleshooting Solutions

| Symptom | Cause | Resolution |
| :--- | :--- | :--- |
| **"Google sign-in session could not be matched" or CSRF 403 errors on forms** | PHP cannot write session files, or `app.baseURL` domain/scheme mismatches the browser URL. | Verify `writable/session` and `writable/cache` are writable by the web server user, and ensure `app.baseURL` in `.env` matches the exact canonical URL (including `https://` in production). |
| **"Only verified SKSU institutional email accounts can sign in"** | User signed into Google with a personal `@gmail.com` account or an email that has no matching active portal user. | Sign in using an active `@sksu.edu.ph` Google account. Clients must submit at least one request first (which auto-creates their client account); staff accounts must be created by an Administrator first. |
| **Emails are not arriving after task assignments or status updates** | Background queue worker is not running or SMTP credentials in `.env` failed authentication. | Run `php spark email:queue 25` manually to see output, check `/staff/email-diagnostics`, inspect `email_notification_queue` rows with `status = 'failed'` (`last_error` column), and check `writable/logs/`. |
| **Account roster import fails with *"Every student number must belong to the selected campus and section"*** | One or more student numbers in the CSV/XLSX are not yet registered in `students` for that exact campus and section. | Confirm all listed students have completed Campus ID registration in that campus and section, or remove unregistered rows before re-uploading. |
| **Registrar cannot mark an ID as `released`** | Today's date is earlier than the registration link's `release_date`, or **Receiver Name** was left blank. | Wait until the scheduled `release_date` (or have an Admin adjust the link's release date if authorized) and always enter the full name of the person receiving the ID. |
| **Staff member cannot reroute a task in `My Tasks`** | The staff member does not have a `supervisor_user_id` assigned, or the task is already completed/closed. | Have an Admin or Department Chief assign a supervisor to both the sending and receiving staff members via **Staff users** or **My Staff**. |
