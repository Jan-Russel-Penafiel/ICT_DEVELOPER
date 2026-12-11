# Software Requirements Specification (SRS)
## SKSU-IOMS / ICT Service Portal

**Document Version:** 1.0  
**Date:** December 10, 2026  
**System Name:** SKSU-IOMS Service Portal (ICT Service Portal)  
**Organization:** Sultan Kudarat State University (SKSU) — Office of Information and Communications Technology  
**Framework / Stack:** PHP 8.2+, CodeIgniter 4.7, CodeIgniter Shield 1.2, MySQL 8.4  

---

## Table of Contents

1. [Purpose and Scope](#1-purpose-and-scope)
   - [1.1 Purpose](#11-purpose)
   - [1.2 Product Vision and Objectives](#12-product-vision-and-objectives)
   - [1.3 Target Users and Stakeholder Classes](#13-target-users-and-stakeholder-classes)
   - [1.4 Project Scope (In-Scope vs. Out-of-Scope)](#14-project-scope-in-scope-vs-out-of-scope)
   - [1.5 Definitions, Acronyms, and Reference Conventions](#15-definitions-acronyms-and-reference-conventions)
2. [Overall System Description](#2-overall-system-description)
   - [2.1 System Architecture Overview](#21-system-architecture-overview)
   - [2.2 Multi-Campus and Departmental Organization](#22-multi-campus-and-departmental-organization)
   - [2.3 Role-Based Access Control (RBAC) Summary](#23-role-based-access-control-rbac-summary)
   - [2.4 Data Model Overview](#24-data-model-overview)
3. [Functional Requirements](#3-functional-requirements)
   - [3.1 Public Portal and Request Intake (`FR-PUB`)](#31-public-portal-and-request-intake-fr-pub)
   - [3.2 Authentication, Google OAuth, and Auto-Provisioned Client Accounts (`FR-AUTH`)](#32-authentication-google-oauth-and-auto-provisioned-client-accounts-fr-auth)
   - [3.3 Client Self-Service Workspace (`FR-CLI`)](#33-client-self-service-workspace-fr-cli)
   - [3.4 Campus ID Registration Cycles and QR Codes (`FR-LNK`)](#34-campus-id-registration-cycles-and-qr-codes-fr-lnk)
   - [3.5 Campus ID Queue, Production Export, and Release (`FR-ID`)](#35-campus-id-queue-production-export-and-release-fr-id)
   - [3.6 Lost-ID Replacement and Cashier Payment Workflow (`FR-REP`)](#36-lost-id-replacement-and-cashier-payment-workflow-fr-rep)
   - [3.7 Institutional Account Batch Preparation and Provisioning CSV Export (`FR-ACC`)](#37-institutional-account-batch-preparation-and-provisioning-csv-export-fr-acc)
   - [3.8 Institutional Email Repair Workflow (`FR-IER`)](#38-institutional-email-repair-workflow-fr-ier)
   - [3.9 Password Reset Verification Workflow (`FR-RST`)](#39-password-reset-verification-workflow-fr-rst)
   - [3.10 ICT Service and Hardware Repair Workflow (`FR-SRF`)](#310-ict-service-and-hardware-repair-workflow-fr-srf)
   - [3.11 Triads Request Supervision and Risk Classification (`FR-TRI`)](#311-triads-request-supervision-and-risk-classification-fr-tri)
   - [3.12 Staff Task Management, Self-Claiming, Peer Routing, and Bulk Actions (`FR-TSK`)](#312-staff-task-management-self-claiming-peer-routing-and-bulk-actions-fr-tsk)
   - [3.13 Departmental Staff Roster Management (`FR-STF`)](#313-departmental-staff-roster-management-fr-stf)
   - [3.14 In-App Notifications and Queued Email Delivery (`FR-NOT`)](#314-in-app-notifications-and-queued-email-delivery-fr-not)
   - [3.15 Executive Analytics, Tasks Monitoring, and Accomplished Reports (`FR-DIR`)](#315-executive-analytics-tasks-monitoring-and-accomplished-reports-fr-dir)
   - [3.16 System Administration, Settings, and Audit Activity Logging (`FR-ADM`)](#316-system-administration-settings-and-audit-activity-logging-fr-adm)
4. [Non-Functional Requirements](#4-non-functional-requirements)
   - [4.1 Performance Requirements (`NFR-PERF`)](#41-performance-requirements-nfr-perf)
   - [4.2 Security and Data Privacy Requirements (`NFR-SEC`)](#42-security-and-data-privacy-requirements-nfr-sec)
   - [4.3 Usability and Accessibility Requirements (`NFR-USA`)](#43-usability-and-accessibility-requirements-nfr-usa)
   - [4.4 Reliability, Availability, and Fault Tolerance (`NFR-REL`)](#44-reliability-availability-and-fault-tolerance-nfr-rel)
   - [4.5 Scalability and Maintainability (`NFR-SCAL`)](#45-scalability-and-maintainability-nfr-scal)
5. [External Interfaces and Constraints](#5-external-interfaces-and-constraints)
   - [5.1 User Interfaces](#51-user-interfaces)
   - [5.2 Hardware Interfaces](#52-hardware-interfaces)
   - [5.3 Software and API Interfaces](#53-software-and-api-interfaces)
   - [5.4 Communications Interfaces](#54-communications-interfaces)
   - [5.5 Regulatory, Legal, and Institutional Constraints](#55-regulatory-legal-and-institutional-constraints)
   - [5.6 Technical, Operational, and Budgetary Constraints](#56-technical-operational-and-budgetary-constraints)

---

## 1. Purpose and Scope

### 1.1 Purpose

This Software Requirements Specification (SRS) defines the functional requirements, non-functional quality attributes, external interfaces, operational workflows, and regulatory/technical constraints of the **SKSU-IOMS Service Portal (ICT Service Portal)**. It serves as the authoritative technical and operational baseline for developers, university ICT administrators, department chiefs, campus registrars and cashiers, auditors, and executive leadership at **Sultan Kudarat State University (SKSU)**.

### 1.2 Product Vision and Objectives

The SKSU-IOMS Service Portal centralizes university-wide student and office ICT service transactions across all seven SKSU campuses into a single web application. Specifically, the software is built to:

1. **Standardize Service Intake:** Replace fragmented paper forms and ad-hoc walk-in logs with structured online intake forms and verifiable reference numbers for Campus ID registrations, lost-ID replacements, institutional email repairs, password resets, and ICT hardware/network/software service requests.
2. **Enforce Hierarchical Triage and Accountability:** Route incoming requests through a structured supervision pipeline (`Triads / ICT In-Charge` &rarr; Risk Classification &rarr; `Department Chiefs` or Open Low-Risk Pool &rarr; `Assigned Staff`), recording immutable audit trails for every assignment, peer reroute, and status transition.
3. **Coordinate Multi-Office Campus Workflows:** Connect Campus Registrars (ID registration cycles and physical ID release), Campus Cashiers (lost-ID payment collection and Official Receipt issuance), and Central/Campus ICT Personnel (verification, ID card printing, Google Workspace CSV provisioning, and technical repairs).
4. **Provide Transparent Self-Service Tracking:** Allow students, faculty, and office personnel to check live ticket progress via public reference tracking or an authenticated SKSU Google OAuth client workspace with automated in-app and email notifications.
5. **Deliver Executive Visibility:** Provide the ICT Director and administrators with real-time campus statistics, active task monitoring, accomplished work reports, and exportable audit logs.

### 1.3 Target Users and Stakeholder Classes

| User Class | System Role Key(s) | Primary Responsibilities & System Usage |
| :--- | :--- | :--- |
| **Public Requester (Unauthenticated)** | *(Guest)* | Submits initial Campus ID registrations (via token/QR link), ICT service/repair requests, institutional email repair requests, password reset requests, or lost-ID replacement requests; tracks status by reference number. |
| **Authenticated Client** | `requester` | Signs in via verified `@sksu.edu.ph` Google OAuth account (auto-created upon first request submission) to view request history, assigned personnel, status updates, and notifications, and submit pre-filled follow-up requests. |
| **Triads (ICT In-Charge)** | `triads` | Performs initial supervision and triage of all incoming requests; classifies tickets as **Low Risk** (open to staff pool) or **High Risk** (routed to a specific Department Chief or Administrator), individually or in bulk. |
| **Department Chiefs** | `chief_ict`, `chief_mis` | Manage the **MIT** (`chief_ict`) and **MIS** (`chief_mis`) departments respectively; manage department staff rosters (`My Staff`), oversee department queues, and directly execute or supervise High-Risk tasks routed by Triads. |
| **Super Staff** | `superstaff` | Cross-departmental supervisory role combining `chief_ict` and `chief_mis` oversight across both MIT and MIS rosters, registration links, and staff accounts. |
| **ICT Operational & Technical Staff** | `ict`, `id_staff`, `it_officer`, `information_system_analyst`, `technical_staff_ict`, `staff` | Claim unassigned Low-Risk tasks, process assigned tasks in `My Tasks`, reroute tasks to peers under the same supervisor, verify/print Campus IDs, prepare Google Workspace account batches, verify password resets, and diagnose/assess/complete hardware & service repairs. |
| **Campus Registrar** | `registrar` | Campus-scoped user who downloads QR codes for campus registration cycles and records physical release of printed Campus IDs to students on or after the scheduled release date. |
| **Campus Cashier** | `cashier` | Campus-scoped user who collects lost-ID replacement fees, records walk-in or online replacement payments, generates Official Receipt (`OR-`) numbers, and prints Official Receipts. |
| **ICT Director** | `ict_director` | University-wide executive role overseeing dashboard analytics, `Tasks Monitoring` (active/pending workloads across staff), `Accomplished Reports` (completed work by staff/period), and staff account administration. |
| **System Administrator / Super Admin** | `admin`, `superadmin` | Full system access across all queues, campus registration links, staff user and supervisor assignments, global system settings, record archiving, email diagnostics, and full system audit logs. |

### 1.4 Project Scope (In-Scope vs. Out-of-Scope)

#### In-Scope
- **Multi-Campus Student ID Lifecycle:** Timed campus registration links with PNG QR code generation, student profile & private ID photo capture, duplicate student-number prevention per campus, verification, production CSV export (`id-production.csv`), and Registrar release tracking.
- **Lost-ID Replacement Accounting:** Online replacement request submission, walk-in cashier payment entry, marking submitted requests as paid, automated Official Receipt (`OR-YYYYMMDD-XXXXXXXX`) generation, and browser-printable Official Receipts.
- **Institutional Account Preparation & Email Repair:** Section-based CSV/XLSX student roster import (validated against registered campus/section students), individual student account generation, Google Workspace bulk-upload CSV export, and dedicated institutional email repair ticketing.
- **Password Reset Verification Queue:** Online reset ticket intake with mandatory staff identity verification prior to credential reset and closure.
- **Structured ICT Service & Hardware Repair Workflow:** Multi-category service intake (Network, Hardware, Software, IT Assistance, Others), printable Service Request Form, and 4-stage fulfillment (Receive &rarr; Technical Diagnosis & cost/30%-threshold check &rarr; Assessment &rarr; Client Conforme acknowledgment).
- **Risk-Based Triage & Task Manager:** Triads supervision queue, High/Low Risk tagging, supervisor routing, self-service staff task claiming (`Take Task`), peer-to-peer task rerouting within the same supervisor team, and bulk queue operations.
- **Dual-Channel Notifications:** Real-time in-app notification badge/feed plus asynchronous MySQL-backed SMTP email notification queue (`php spark email:queue`) with automatic retry and exponential backoff.
- **Security, Compliance & Auditing:** CodeIgniter Shield authentication, `@sksu.edu.ph` Google OAuth 2.0 sign-in, automatic HTTP activity logging with CSV export, and Philippine regulatory policy views (Privacy, Terms, Cookie, and Refund policies).

#### Out-of-Scope
- **Online Payment Gateways & Automated Refunds:** The system does not process credit cards, e-wallets, or online banking transactions, nor does it issue financial refunds; payments are collected in person and recorded by authorized Campus Cashiers.
- **Direct Google Workspace Admin SDK Provisioning:** The portal generates Google Workspace-compatible CSV import files and tracks institutional email repair/reset workflows rather than mutating Google Directory accounts directly via API.
- **Direct Card Printer Hardware Drivers:** The portal exports standardized production CSV data and stores private student ID photos; physical PVC card layout rendering is performed in dedicated ID card printing software.
- **Server-Side PDF Generation (`Dompdf`):** Printable forms (Service Request Form, Official Receipt, data tables) use dedicated CSS `@media print` stylesheets rather than server-side PDF rendering due to upstream Composer security advisories on available Dompdf releases.
- **Non-SKSU Consumer Identity Providers:** Public self-registration with arbitrary external email addresses (Gmail, Yahoo, etc.) for portal login is disallowed; portal sign-in via Google OAuth is strictly restricted to verified `@sksu.edu.ph` accounts.

### 1.5 Definitions, Acronyms, and Reference Conventions

- **SKSU:** Sultan Kudarat State University.
- **IOMS:** Information and Operations Management System.
- **MIT:** The staff team supervised by a user with the `chief_ict` role.
- **MIS:** The staff team supervised by a user with the `chief_mis` role.
- **Triads:** ICT In-Charge supervisory group responsible for initial triage and risk classification of all incoming requests.
- **OR:** Official Receipt recorded by a Campus Cashier for a lost-ID replacement fee.
- **Reference Number Formats:** New ticket references use 64 bits of cryptographic randomness (`bin2hex(random_bytes(8))`) formatted in uppercase:
  - `ID-YYMMDD-<16-HEX>` — New Campus ID Registration Request
  - `IDR-YYMMDD-<16-HEX>` — Lost-ID Replacement Request
  - `RST-YYMMDD-<16-HEX>` — Password Reset Request
  - `SRF-YYMMDD-<16-HEX>` — ICT Service / Hardware Repair Request
  - `IER-YYMMDD-<16-HEX>` — Institutional Email Repair Request
  - `OR-YYYYMMDD-<8-HEX>` — Cashier Official Receipt Number

---

## 2. Overall System Description

### 2.1 System Architecture Overview

The application follows a layered Model-View-Controller-Service (MVCS) web architecture built on **CodeIgniter 4.7**, backed by **MySQL 8.4**, and deployable as a single Apache/PHP host, a containerized Docker Compose stack, or a horizontally scaled multi-node cluster behind an **Nginx** reverse proxy/load balancer.

```mermaid
flowchart TB
    subgraph Clients["Users & Browsers"]
        PUB["Public Requesters<br/>(Students / Faculty / Offices)"]
        CLI["Authenticated SKSU Clients<br/>(Google OAuth @sksu.edu.ph)"]
        STF["Staff, Chiefs, Triads, Registrar,<br/>Cashier, Director, Admin"]
    end

    subgraph Edge["Reverse Proxy / Web Tier"]
        NGX["Nginx Load Balancer (Optional)<br/>TLS Termination & Least-Connections"]
        APA["Apache / PHP 8.2+<br/>CodeIgniter 4.7 Application"]
    end

    subgraph Security["Global & Route Filters"]
        FIL["ForceHTTPS • CSRF • SessionAuth (Shield)<br/>StaffOnlyFilter • GroupFilter • ActivityLogFilter"]
    end

    subgraph Core["Application Services"]
        SVC_PUB["PublicPortalService &<br/>ClientAccountService"]
        SVC_ID["IdManagementService"]
        SVC_ACC["AccountManagementService &<br/>InstitutionalEmailRequestService"]
        SVC_REP["RepairRequestService &<br/>ResetTicketService"]
        SVC_TSK["TaskManagerService &<br/>StatusTransitionService"]
        SVC_NOT["NotificationModel &<br/>EmailService (PHPMailer)"]
    end

    subgraph Storage["Persistence & Background Workers"]
        DB[("MySQL 8.4 Database<br/>Operational Tables + ci_sessions")]
        FS[("Private File Storage<br/>writable/private/id-photos<br/>writable/uploads/account-batches")]
        WRK["CLI Worker (php spark email:queue)<br/>Windows Task Scheduler / Linux Cron"]
    end

    subgraph External["External Services"]
        GOOG["Google OAuth 2.0 / OIDC<br/>(hd=sksu.edu.ph)"]
        SMTP["Institutional SMTP Server<br/>(STARTTLS / SMTPS)"]
    end

    PUB & CLI & STF -->|HTTPS| NGX --> APA --> FIL --> Core
    SVC_PUB & SVC_ID & SVC_ACC & SVC_REP & SVC_TSK --> DB
    SVC_PUB & SVC_ACC --> FS
    FIL -->|Google Sign-In| GOOG
    SVC_TSK & SVC_NOT -->|Enqueue Jobs| DB
    WRK -->|Claim & Poll Queue| DB
    WRK -->|Deliver HTML/Text Mail| SMTP
```

### 2.2 Multi-Campus and Departmental Organization

1. **Seeded University Campuses (`campuses` table):**
   - `ACCESS` — ACCESS Campus (Main)
   - `ISULAN` — Isulan Campus
   - `TACURONG` — Tacurong Campus
   - `KALAMANSIG` — Kalamansig Campus
   - `BAGUMBAYAN` — Bagumbayan Campus
   - `PALIMBANG` — Palimbang Campus
   - `LUTAYAN` — Lutayan Campus
2. **Campus Data Isolation:** Staff accounts in the `registrar` and `cashier` roles require a mandatory `campus_id` in `staff_profiles` and can only view, release, or record payments for students belonging to their assigned campus.
3. **ICT Staff Supervision:** Operational ICT staff are linked to a supervisor through `staff_profiles.supervisor_user_id`; an MIT or MIS chief's Shield role determines team categorization.

### 2.3 Role-Based Access Control (RBAC) Summary

Access is enforced at two layers: route-level filters (`auth`, `staffonly`, `group:...`) in `app/Config/Routes.php` and granular permission checks (`Config\AuthGroups` & `RbacService`) across 16 roles and 36 permissions (`ids.*`, `accounts.*`, `resets.*`, `repairs.*`, `links.*`, `settings.*`, `tasks.*`, `staff.*`, `audit.view`, `reports.*`, `notifications.*`).

- **Full Wildcard (`*`) Access:** `superadmin`, `admin`, `ict_director`
- **Triage & Supervision:** `triads` (all queues view/update + `tasks.assign`, `tasks.manage`, `tasks.route`, `audit.view`, `reports.*`)
- **Departmental Leadership:** `chief_ict`, `chief_mis`, `superstaff` (`tasks.assign`, `tasks.manage`, `staff.manage/create/update`, `repairs.*`, `audit.view`, `reports.*`; `superstaff` adds `links.view/create`, `staff.delete`, `notifications.manage`)
- **ICT Operations:** `ict` (manage/view/create/update/export IDs & accounts; manage/view/update resets & repairs; `tasks.view/route`), `it_officer` (manage queues + `tasks.assign/manage/route`)
- **Specialist / Departmental Staff:** `id_staff` (`ids.manage/view/update`, `links.view`), `information_system_analyst`, `technical_staff_ict`, `staff` (`repairs.view/update`, `tasks.view/route`, `notifications.view`)
- **Campus Offices:** `registrar` (`ids.manage/view/update`, `links.view` — campus-scoped, release queue restricted), `cashier` (`ids.manage/view/update` — campus-scoped replacement payment operations)
- **Client Portal:** `requester` (strictly isolated to `/client/*` and public submission routes via `StaffOnlyFilter`; sees only records where `requester_user_id` matches their authenticated user ID)

### 2.4 Data Model Overview

```mermaid
erDiagram
    CAMPUSES ||--o{ STUDENTS : "enrolls"
    CAMPUSES ||--o{ REGISTRATION_LINKS : "publishes"
    CAMPUSES ||--o{ ACCOUNT_BATCHES : "scopes"
    CAMPUSES ||--o{ STAFF_PROFILES : "assigns"
    USERS ||--o| STAFF_PROFILES : "has profile"
    USERS ||--o{ STAFF_PROFILES : "supervises"
    STUDENTS ||--o{ ID_REQUESTS : "requests ID/replacement"
    REGISTRATION_LINKS ||--o{ ID_REQUESTS : "originates"
    ACCOUNT_BATCHES ||--o{ ACCOUNTS : "contains"
    STUDENTS ||--o| ACCOUNTS : "provisioned"
    STUDENTS ||--o{ RESET_REQUESTS : "links optional"
    USERS ||--o{ ID_REQUESTS : "owns (requester_user_id)"
    USERS ||--o{ REPAIR_REQUESTS : "owns (requester_user_id)"
    USERS ||--o{ INSTITUTIONAL_EMAIL_REQUESTS : "owns (requester_user_id)"
    USERS ||--o{ RESET_REQUESTS : "owns (requester_user_id)"
    USERS ||--o{ TASK_ASSIGNMENTS : "assigned_to / assigned_by"
    USERS ||--o{ NOTIFICATIONS : "receives"
    USERS ||--o{ EMAIL_NOTIFICATION_QUEUE : "queued for"
    USERS ||--o{ ACTIVITY_LOGS : "generates"
    USERS ||--o{ STATUS_LOGS : "records"
```

Key database tables:
- **Core Reference & Identity:** `users`, `auth_identities`, `auth_groups_users`, `auth_remember_tokens`, `ci_sessions`, `campuses`, `settings`, `staff_profiles`.
- **Service & Ticket Entities:** `registration_links`, `students`, `id_requests` (`type`: `new` or `replacement`), `account_batches`, `accounts`, `institutional_email_requests`, `reset_requests`, `repair_requests`.
- **Workflow, Messaging & Audit:** `task_assignments` (polymorphic via `request_type` + `request_id`, `assignment_stage`: `supervisor` or `staff`, `risk_level`: `high` or `low`), `assignment_history`, `status_logs`, `notifications`, `email_notification_queue`, `activity_logs`.

---

## 3. Functional Requirements

### 3.1 Public Portal and Request Intake (`FR-PUB`)

- **FR-PUB-01 (Landing Page & Unified Request Picker):**
  - *Description:* The system shall provide a public landing page (`/`) and an interactive unified request submission hub (`/id`) offering six actions: Campus ID Registration, ICT Service Request, Institutional Email Repair, Password Reset Request, Lost-ID Replacement Request, and Request Tracking.
  - *Behavior:* Selecting a service type dynamically reveals the corresponding form panel without a page reload, or pre-selects it via query parameter (`?request=repair`, `?request=institutional-email`, `?request=reset`, `?request=replacement`, `?request=track`).

- **FR-PUB-02 (Public Campus ID Registration):**
  - *Trigger:* Visitor opens `/register/{token}` or selects an active campus link from `/id`.
  - *Inputs & Validation:*
    - `account_email`: Required, valid email ending in `@sksu.edu.ph` (max 254 chars).
    - `student_no`: Required (max 50 chars), must be unique within the link's `campus_id`.
    - `first_name` (max 80), `last_name` (max 80), optional `middle_name` (max 80).
    - `program_strand` (max 120), `year_level` (max 30), `section` (max 50), `contact_no` (max 30), optional personal `email` (valid email, max 160).
    - `photo`: Optional file upload; if supplied, must be `image/jpeg` or `image/png` and `<= 5 MB`.
    - `consent`: Mandatory privacy notice acknowledgment.
  - *System Behavior:* Verifies the registration link is active (`is_active = 1`) and current server time is between `opens_at` and `closes_at`. Stores any uploaded photo in `writable/private/id-photos` (outside `public/`). Atomically resolves/creates the client account, inserts `students` and `id_requests` (`type = 'new'`, `status = 'submitted'`), logs initial status in `status_logs`, and notifies all active `triads` users.
  - *Output:* Generates reference `ID-YYMMDD-<16-HEX>` and redirects to `/client/requests` (if signed in as client) or `/id?ref=<reference>`.

- **FR-PUB-03 (Public Lost-ID Replacement Submission):**
  - *Trigger:* POST to `/replacement-request`.
  - *Inputs & Validation:* `student_no` (required, max 50), `campus_id` (required integer), `account_email` (required `@sksu.edu.ph` email).
  - *System Behavior:* Verifies the student exists in the selected campus and does not already have an active replacement request in `submitted`, `processing`, `paid`, `verified`, or `printed` status. Creates an `id_requests` record with `type = 'replacement'` and `status = 'submitted'`, logs status, and notifies `triads`.
  - *Output:* Returns reference `IDR-YYMMDD-<16-HEX>`.

- **FR-PUB-04 (Public ICT Service / Hardware Repair Submission):**
  - *Trigger:* GET/POST `/repair-request`.
  - *Inputs & Validation:* `account_email` (`@sksu.edu.ph`), `office` (required, max 160), `client_name` (required, max 160), `contact_number` (required, max 30), `service_description` (required, max 2,000 chars), at least one service type checkbox (`service_type_network`, `service_type_hardware`, `service_type_software`, `service_type_it_assistance`, `service_type_others` + optional `service_type_others_specify`), optional `is_priority` flag, and optional `schedule`.
  - *System Behavior:* Creates `repair_requests` row (`status = 'submitted'`), logs status, and notifies `triads`.
  - *Output:* Generates reference `SRF-YYMMDD-<16-HEX>` and redirects unauthenticated users directly to the print-ready Service Request Form (`/repair-request/{reference}/print`) or authenticated clients to `/client/requests`.

- **FR-PUB-05 (Public Institutional Email Repair Submission):**
  - *Trigger:* POST `/institutional-email-request`.
  - *Inputs & Validation:* `account_email` (`@sksu.edu.ph`), `office` (max 160), `client_name` (max 160), `contact_number` (max 30), `institutional_email` (valid email to repair, max 190), `service_description` (max 2,000), optional `is_priority` and `schedule`.
  - *System Behavior:* Creates `institutional_email_requests` row (`status = 'submitted'`), logs status, and notifies `triads`.
  - *Output:* Generates reference `IER-YYMMDD-<16-HEX>`.

- **FR-PUB-06 (Public Password Reset Submission):**
  - *Trigger:* GET/POST `/reset-request`.
  - *Inputs & Validation:* `account_email` (`@sksu.edu.ph`), `student_no` (required, max 50), `requester_name` (required, max 160), `contact` (email or mobile number, required, max 160).
  - *System Behavior:* Links `student_id` automatically if `student_no` matches an existing student record; creates `reset_requests` row (`channel = 'online'`, `status = 'requested'`), logs status, and notifies `triads`.
  - *Output:* Generates reference `RST-YYMMDD-<16-HEX>`.

- **FR-PUB-07 (Public Reference Number Tracking):**
  - *Trigger:* GET/POST `/track` or `/id?request=track&ref={ref}`.
  - *Inputs:* Exact ticket reference number (`ref`).
  - *System Behavior:* Searches `id_requests`, `institutional_email_requests`, `repair_requests`, and `reset_requests` in order, retrieving current ticket status, non-sensitive summary fields, and chronological `status_logs`.
  - *Output:* Displays current status badge, relevant dates/campus, and timestamped status transition history.

---

### 3.2 Authentication, Google OAuth, and Auto-Provisioned Client Accounts (`FR-AUTH`)

- **FR-AUTH-01 (Staff Credential Sign-In):**
  - *Description:* Staff accounts shall sign in at `/login` via CodeIgniter Shield (`email_password` identity) with optional 30-day "Remember me" persistence. Public user self-registration at `/register` is disabled.

- **FR-AUTH-02 (Auto-Provisioning of Client Accounts on First Request):**
  - *Description:* When an unauthenticated user submits any public request form with a valid `@sksu.edu.ph` institutional email:
    1. If no user exists for that email, the system automatically creates an active Shield user in the `requester` group with a derived unique username, `full_name`, and a random undisclosed 67-character password (`'A!7' . bin2hex(random_bytes(32))`), and associates the submitted request's `requester_user_id` with this account.
    2. If a `requester` account already exists for that email, the system blocks anonymous submission and instructs the user to sign in with SKSU Google first to prevent unauthorized spoofing of an existing client's email.
    3. If a staff account owns that email, public client submission under that email is rejected with instructions to contact ICT.

- **FR-AUTH-03 (Google OAuth 2.0 Sign-In & Domain Enforcement):**
  - *Trigger:* User clicks "Sign in with Google" (`/auth/google` &rarr; `/auth/google/callback`).
  - *System Behavior:*
    1. Generates a 256-bit cryptographic `state` token stored in the session and validates it with `hash_equals()` on callback.
    2. Restricts OAuth hosted domain (`hd`) to `sksu.edu.ph` and verifies the returned OpenID Connect JWT ID token (allowing up to 60 seconds of clock-skew leeway).
    3. Enforces `email_verified === true` and confirms the email ends with `@sksu.edu.ph`.
    4. Matches an existing active portal user by `google_id` or `email`; links `users.google_id` on first Google login and prevents cross-linking if already bound to a different Google subject ID.
    5. Logs the `login` event in `activity_logs` and redirects `requester` users to `/client/requests` and staff users to `/staff` (or `/staff/triads/requests` for `triads`).

---

### 3.3 Client Self-Service Workspace (`FR-CLI`)

- **FR-CLI-01 (My Requests Dashboard):**
  - *Route:* `GET /client/requests` (restricted to `group:requester`).
  - *Behavior:* Aggregates all non-deleted Campus ID registrations, Lost-ID replacements, ICT service requests, institutional email repairs, and password reset tickets where `requester_user_id` equals the signed-in user. Supports filtering by request type (`all`, `repair_request`, `institutional_email_request`, `reset_request`, `id_request`, `replacement`), displays assigned supervisor/staff names and risk levels, and provides an inline modal for submitting new requests with auto-populated defaults (`office`, `client_name`, `student_no`, `campus_id`, `contact_number`, readonly `account_email`) drawn from prior submissions.

- **FR-CLI-02 (Client Notifications Center):**
  - *Routes:* `/client/notifications`, `/client/notifications/unread-count`, `/client/notifications/recent`, `/client/notifications/{id}/mark-read`, `/client/notifications/mark-all-read`.
  - *Behavior:* Displays status-change notifications for the client's own requests with unread badge polling and single/bulk mark-as-read controls.

- **FR-CLI-03 (Strict Workspace Isolation):**
  - *Behavior:* `StaffOnlyFilter` intercepts any attempt by a `requester` user to access `/staff/*` routes and redirects them to `/client/requests`.

---

### 3.4 Campus ID Registration Cycles and QR Codes (`FR-LNK`)

- **FR-LNK-01 (Create, Update, and Archive Registration Links):**
  - *Routes:* `GET /staff/links`, `POST /staff/links`, `POST /staff/links/{id}/edit`, `POST /staff/links/{id}/delete`.
  - *Authorized Roles:* View: `admin`, `chief_ict`, `chief_mis`, `superstaff`, `ict_director`; Create: `admin`, `superstaff`; Edit/Archive: `admin`.
  - *Inputs & Validation:* `campus_id` (valid campus), `school_year` (4-digit year auto-expands to `YYYY - YYYY+1`, max 20 chars), `opens_at` (datetime), `closes_at` (datetime strictly after `opens_at`), `release_date` (date), and `is_active` (`0` or `1` on edit).
  - *Behavior:* Generates a unique 48-hex-character token (`bin2hex(random_bytes(24))`). Links whose `closes_at` timestamp has passed automatically evaluate as `Inactive`. Deleting archives the link via soft delete (`deleted_at`).

- **FR-LNK-02 (Campus QR Code Generation):**
  - *Route:* `GET /staff/links/{id}/qr` (`group:admin,registrar`).
  - *Behavior:* Enforces campus scoping for Registrars (returns HTTP 404 if link belongs to another campus) and renders a `600x600` PNG QR code (20px margin) encoding `site_url('register/' . $token)`.

---

### 3.5 Campus ID Queue, Production Export, and Release (`FR-ID`)

```mermaid
stateDiagram-v2
    [*] --> submitted : Public ID Registration
    submitted --> verified : Staff Verifies Details
    submitted --> needs_correction : Incomplete / Invalid Data
    submitted --> rejected : Invalid Request
    needs_correction --> verified : Corrected & Re-verified
    needs_correction --> rejected : Rejected
    verified --> printed : ID Card Printed (printed_at)
    paid --> printed : Replacement Card Printed (printed_at)
    printed --> released : Physical Handover (released_at, received_by)
    released --> [*]
    rejected --> [*]
```

- **FR-ID-01 (ID Request Queue & Role Filtering):**
  - *Route:* `GET /staff/ids`.
  - *Behavior:* Displays Campus ID requests filtered by the viewer's scope: Registrars see only their assigned campus's release-eligible queue; Chiefs see requests assigned to themselves or their supervised staff; regular assigned staff see their assigned items; Admins and ICT see all campuses.

- **FR-ID-02 (Student Record Editing & Archiving):**
  - *Routes:* `POST /staff/ids/{id}/edit` (`admin`, `ict`), `POST /staff/ids/{id}/delete` (`admin`).
  - *Behavior:* Allows updating student demographics (`student_no`, names, `program_strand`, `year_level`, `section`, `contact_no`, `email`) while preventing duplicate `student_no` within the same campus. Delete soft-archives the request.

- **FR-ID-03 (ID Status Transitions & Release Gate):**
  - *Route:* `POST /staff/ids/{id}/status`.
  - *Rules:*
    1. Only `admin`, `ict`, `registrar`, the assigned staff member, or the High-Risk assigned Department Chief may transition status.
    2. Registrars (who are not `admin`/`ict`) may only perform the `printed` &rarr; `released` transition.
    3. Transitioning to `printed` stamps `printed_at`.
    4. Transitioning a new ID (`type != 'replacement'`) to `released` requires `release_date <= today` and a non-empty `received_by` name; stamps `released_at` and `received_by`.
    5. Logs transition in `status_logs` and dispatches supervisor, chief, client in-app, and requester email notifications.

- **FR-ID-04 (Production CSV Export):**
  - *Route:* `GET /staff/ids/export` (`admin`, `ict`).
  - *Output:* Streams `id-production.csv` containing `Reference, Student No, Name, Campus, Program, Section, Status` for all accessible requests in `verified` or `printed` status.

---

### 3.6 Lost-ID Replacement and Cashier Payment Workflow (`FR-REP`)

- **FR-REP-01 (Walk-In Replacement Payment Recording):**
  - *Route:* `POST /staff/replacements` (`superuser`, `admin`, `cashier`).
  - *Inputs:* `student_no` (validated against the Cashier's assigned campus).
  - *Behavior:* Generates Official Receipt number `OR-YYYYMMDD-<8-HEX>`. If the student has an existing `submitted` or `processing` replacement ticket, updates it to `status = 'paid'`, stamps `or_number` and `paid_at`; otherwise creates a new `id_requests` (`type = 'replacement'`, `status = 'paid'`) with reference `IDR-YYMMDD-<16-HEX>`.

- **FR-REP-02 (Mark Submitted Replacement as Paid):**
  - *Route:* `POST /staff/replacements/{id}/mark-paid`.
  - *Behavior:* Prevents duplicate payment if already `paid` or possessing an `or_number`; assigns generated `OR-` number, sets `status = 'paid'` and `paid_at`, logs status, and notifies the requester.

- **FR-REP-03 (Edit OR Number & Print Official Receipt):**
  - *Routes:* `POST /staff/replacements/{id}/edit` (`superuser`, `admin`, `cashier`), `GET /staff/replacements/{id}/receipt`.
  - *Behavior:* Allows correcting `or_number` (max 60 chars) and renders a print-formatted Official Receipt view (`staff/official_receipt`) displaying receipt number, payment timestamp, student details, campus, and configured replacement fee.

---

### 3.7 Institutional Account Batch Preparation and Provisioning CSV Export (`FR-ACC`)

- **FR-ACC-01 (Roster Template Download):**
  - *Routes:* `GET /staff/accounts/import-template` (`.xlsx`) and `GET /staff/accounts/import-template.csv` (`.csv`) (`admin`, `ict`).
  - *Output:* Provides pre-formatted spreadsheet/CSV templates with header `student_no, First Name, Last Name, Domain Extension, Default Password, Organizational Unit`.

- **FR-ACC-02 (Section Roster Batch Import):**
  - *Route:* `POST /staff/accounts/import` (`admin`, `ict`).
  - *Inputs & Validation:* `campus_id` (valid campus), `section` (required), uploaded file (`.csv` or `.xlsx`, `<= 10 MB`, containing `student_no` header, 1 to 500 unique student numbers).
  - *System Behavior:*
    1. Verifies every listed `student_no` already exists in `students` under the selected `campus_id` and normalized `section`.
    2. Constructs institutional email addresses as `strtolower(str_replace(['.', ' '], '', first_name . last_name)) . '@' . email_domain`.
    3. Rejects the import if any listed student already has an account in `accounts`.
    4. Atomically inserts `account_batches` and `accounts` (`org_unit = '/Students/' . campus_id`), and stores the source file in `writable/uploads/account-batches/`.

- **FR-ACC-03 (Individual Student Institutional Account Creation):**
  - *Route:* `POST /staff/accounts/individual` (`admin`, `ict`).
  - *Inputs:* `student_id`, `org_unit`, `default_password`.
  - *Behavior:* Validates no duplicate email exists, inserts an individual `accounts` record (`account_batch_id = NULL`), and immediately downloads a 1-row Google Workspace provisioning CSV.

- **FR-ACC-04 (Google Workspace Batch CSV Export & Batch Lifecycle):**
  - *Routes:* `GET /staff/accounts/{id}/export`, `GET /staff/accounts/{id}/source`, `POST /staff/accounts/{id}/edit`, `POST /staff/accounts/{id}/status`, `POST /staff/accounts/{id}/delete`.
  - *Behavior:* Exports Google Workspace bulk-upload CSV (`First Name, Last Name, Email Address, Password, Org Unit Path, Change Password at Next Sign-In` with 16-hex random initial passwords and `TRUE` forced password change) and stamps `exported_at`. Supports downloading original source files, toggling batch status (`active`/`inactive`), and archiving batches (soft-deleting accounts/batch and unlinking stored source file).

---

### 3.8 Institutional Email Repair Workflow (`FR-IER`)

- **FR-IER-01 (Staff Creation, Editing, Status Transition, and Archiving):**
  - *Routes:* `POST /staff/accounts/institutional-email`, `.../edit`, `.../status`, `.../delete`.
  - *Status Machine:*
    - `submitted` / `assigned` &rarr; `received`, `completed`, or `rejected`
    - `received` / `diagnosed` / `assessed` &rarr; `completed` or `rejected`
  - *Rules:* Only the assigned staff member or High-Risk assigned supervisor may transition status. Transitioning to `received` records `received_by_staff_id` and `received_at`. Transitioning to `rejected` requires a non-empty rejection `reason` saved to `assessment`. All transitions notify supervisors, chiefs, and the requester.

---

### 3.9 Password Reset Verification Workflow (`FR-RST`)

```mermaid
stateDiagram-v2
    [*] --> requested : Online Submission
    requested --> verified : Identity Verified (verified_by)
    requested --> rejected : Verification Failed
    verified --> reset : Credentials Reset
    verified --> rejected : Rejected
    reset --> closed : Ticket Closed
    closed --> [*]
    rejected --> [*]
```

- **FR-RST-01 (Password Reset Queue & Transitions):**
  - *Routes:* `GET /staff/resets`, `POST /staff/resets/{id}/status`, `POST /staff/resets/{id}/edit`, `POST /staff/resets/{id}/delete`.
  - *Rules:* Enforces sequential identity verification (`requested` &rarr; `verified` [stamps `verified_by`] &rarr; `reset` &rarr; `closed`, or `rejected` from `requested`/`verified`). Only `admin`, `ict`, the assigned staff member, or the assigned High-Risk chief may transition status.

---

### 3.10 ICT Service and Hardware Repair Workflow (`FR-SRF`)

```mermaid
stateDiagram-v2
    [*] --> submitted : Client Submits SRF
    submitted --> received : Assigned Staff Receives
    received --> diagnosed : Technical Diagnosis Saved
    diagnosed --> assessed : Technical Assessment Saved
    assessed --> completed : Client Conforme Recorded
    submitted --> rejected : Rejected with Reason
    received --> rejected : Rejected with Reason
    diagnosed --> rejected : Rejected with Reason
    assessed --> rejected : Rejected with Reason
    completed --> [*]
    rejected --> [*]
```

- **FR-SRF-01 (Receive Service Request):**
  - *Route:* `POST /staff/repairs/{id}/receive`.
  - *Behavior:* Transitions `submitted` &rarr; `received` and stamps `received_by_staff_id` and `received_at`. (Note: Assigning or self-claiming a repair request at the `staff` stage also automatically marks it `received` so diagnosis can proceed immediately.)

- **FR-SRF-02 (Technical Diagnosis):**
  - *Route:* `POST /staff/repairs/{id}/diagnosis`.
  - *Precondition:* Request must be assigned to the acting staff member (or High-Risk Chief) and in `received`, `assigned`, or `diagnosed` status.
  - *Inputs:* `can_be_repaired` (`1` = Yes, `0` = No), `diagnosis_parts_replacement` (boolean), `diagnosis_cost_exceeds_30_percent` (boolean), `diagnosis_incompatible_software` (boolean), `acquisition_cost` (decimal `10,2`).
  - *Behavior:* Saves diagnostic findings and transitions status to `diagnosed`.

- **FR-SRF-03 (Technical Assessment):**
  - *Route:* `POST /staff/repairs/{id}/assessment`.
  - *Precondition:* Request must be `diagnosed` (or `assessed` for updates) and owned by the assigned staff/High-Risk Chief.
  - *Inputs:* `assessment` narrative text.
  - *Behavior:* Stamps `assessment`, `assessment_date` (current date), and `assessed_by_staff_id`, transitioning status to `assessed`.

- **FR-SRF-04 (Client Conforme & Completion):**
  - *Route:* `POST /staff/repairs/{id}/conforme`.
  - *Precondition:* Request must be `assessed` and owned by the assigned staff/High-Risk Chief.
  - *Inputs:* `conforme_client_name` (client's acknowledging name).
  - *Behavior:* Stamps `conforme_client_name` and `conforme_date`, transitioning status to `completed`.

- **FR-SRF-05 (Rejection, Editing, Archiving, and Printable Form):**
  - *Routes:* `POST /staff/repairs/{id}/reject` (requires reason stored in `assessment`), `POST /staff/repairs/{id}/edit`, `POST /staff/repairs/{id}/delete`, `GET /repair-request/{ref}/print` (renders official university print stylesheet layout with all client, diagnosis, assessment, and conforme blocks).

---

### 3.11 Triads Request Supervision and Risk Classification (`FR-TRI`)

- **FR-TRI-01 (Unified Supervision Queue):**
  - *Route:* `GET /staff/triads/requests` (`group:triads`).
  - *Behavior:* `triads` users are automatically routed here from `/staff` and `/staff/my-task`. Displays all five incoming request queues (Campus IDs, Replacements, Password Resets, Service/Repair Requests, Institutional Email Repairs) in one supervision workspace.

- **FR-TRI-02 (Low-Risk vs. High-Risk Classification & Supervisor Routing):**
  - *Routes:* `POST /staff/task-assignment/assign`, `GET /staff/task-assignment/staff/available`.
  - *Behavior:*
    - **Low Risk (`risk_level = 'low'`):** Marks `risk_level = 'low'` directly on the request record without creating a `task_assignments` row, publishing the request into the open Low-Risk pool (`Visible Requests`) where any operational staff member can self-claim it.
    - **High Risk (`risk_level = 'high'`):** Requires selecting an active eligible supervisor (`chief_ict`, `chief_mis`, `superuser`, or `admin`) and optional notes (`<= 1,000` chars). Creates/updates a `supervisor`-stage `task_assignments` row, stamps `risk_level = 'high'` on the request, logs `assignment_history`, and sends assignment notifications (in-app + queued email).
    - **Reassignment Lock:** Once assigned staff has already changed a ticket's status (`hasStatusChanged() === true`), changing the supervisor is blocked (HTTP 409).

- **FR-TRI-03 (Bulk Triage Assignment):**
  - *Route:* `POST /staff/task-assignment/bulk` (`group:triads`).
  - *Behavior:* Applies Low-Risk marking or High-Risk supervisor assignment across 1 to 100 selected requests of the same type in one submission, skipping terminal tickets and reporting per-item success/failure counts.

---

### 3.12 Staff Task Management, Self-Claiming, Peer Routing, and Bulk Actions (`FR-TSK`)

- **FR-TSK-01 (`My Tasks` Workspace):**
  - *Route:* `GET /staff/my-task`.
  - *Behavior:* Displays all tasks assigned to the logged-in user (`staff` stage, plus `supervisor` stage for Department Chiefs/SuperStaff), with live type-count tabs (`All`, `ICT Service`, `Institutional Email`, `ID Request`, `ID Replacement`, `Password Reset`, `Completed`) and instant client-side date/keyword filtering.

- **FR-TSK-02 (Visible Requests Pool & Self-Claiming / `Take Task`):**
  - *Routes:* `GET /staff/my-task?view=visible`, `POST /staff/my-task/take`.
  - *Behavior:* Non-chief operational staff can browse all Low-Risk requests (`risk_level = 'low'`) across all five ticket types and claim any unassigned ticket. Claiming atomically creates a `staff`-stage `task_assignments` record (`Self-assigned from unassigned queue.`), transitions `repair_request` and `institutional_email_request` tickets to `received`, records `assignment_history`, and prevents race-condition double-claiming (HTTP 409).

- **FR-TSK-03 (Peer-to-Peer Task Rerouting):**
  - *Route:* `POST /staff/my-task/route`.
  - *Preconditions:* Acting user must hold the active `staff`-stage assignment, the ticket must not be in a terminal status (`completed`, `closed`, `rejected`, `released`, `cancelled`), and both the sender and target recipient must be active staff reporting to the **same `supervisor_user_id`**.
  - *Inputs:* `task_assignment_id`, `route_to_user_id`, `request_id`, `request_type`, mandatory `routing_notes` (max 1,000 chars).
  - *Behavior:* Atomically soft-deletes the sender's assignment (verifying `affectedRows() === 1` to block concurrent reroutes), creates the recipient's `staff`-stage assignment, logs `task_routed` in `assignment_history`, and dispatches in-app + queued email notifications to the recipient.

- **FR-TSK-04 (Task Details & Routing History Inspection):**
  - *Routes:* `GET /staff/my-task/task-details/{id}`, `GET /staff/my-task/routing-history/{id}`.
  - *Behavior:* Returns JSON payloads with complete request metadata and chronological assignment/rerouting audit entries for modal display.

- **FR-TSK-05 (Bulk Queue Operations):**
  - *Route:* `POST /staff/bulk-requests/apply`.
  - *Behavior:* Allows authorized staff to select 1 to 100 items in a queue table and apply bulk status updates, bulk `mark_paid` (for replacements by `superuser`/`admin`/`cashier`), or bulk `archive` (for authorized delete roles), enforcing required parameters (`received_by` on ID release, `reason` on repair/email rejection) and reporting partial failures cleanly.

---

### 3.13 Departmental Staff Roster Management (`FR-STF`)

- **FR-STF-01 (`My Staff` Roster & Workload View):**
  - *Route:* `GET /staff/my-staff` (`ict_director`, `chief_ict`, `chief_mis`, `superstaff`).
  - *Behavior:* Chiefs view/manage staff linked through `supervisor_user_id`; `ict_director` and `superstaff` view both teams categorized by the supervisor's chief role. Displays per-staff task counts by status and detailed modal statistics (`/staff/my-staff/{userId}/details`).

- **FR-STF-02 (Add Existing Staff, Create New Staff Account, & Safe Removal):**
  - *Routes:* `POST /staff/my-staff/add`, `POST /staff/my-staff/create-account`, `POST /staff/my-staff/{userId}/remove`.
  - *Behavior:* Allows chiefs to attach unassigned `ict` or `id_staff` accounts to their supervision, create new accounts pre-bound to `supervisor_user_id`, and remove staff **only when the staff member has zero active (non-completed/non-cancelled) task assignments**.

---

### 3.14 In-App Notifications and Queued Email Delivery (`FR-NOT`)

- **FR-NOT-01 (In-App Notification Center & Live Unread Polling):**
  - *Routes:* `/staff/notifications`, `/staff/notifications/unread-count`, `/staff/notifications/recent`, `/staff/notifications/{id}/mark-read`, `/staff/notifications/mark-all-read`, `/staff/notifications/cleanup` (`superadmin`, `ict_director`).
  - *Behavior:* Stores JSON-enriched notifications for new request arrivals (to `triads`), supervisor/staff assignments, peer task reroutes, supervisor/chief status alerts, and client status updates.

- **FR-NOT-02 (Asynchronous Database-Backed Email Queue & CLI Worker):**
  - *Command:* `php spark email:queue [limit] [--watch]` (`1 <= limit <= 100`, default `25`).
  - *Behavior:*
    1. Enqueues outbound notifications (`assignment`, `status_update`, `task_routed`, `requester_status_update`) into `email_notification_queue` during HTTP requests so SMTP latency never blocks user transactions.
    2. Atomically claims pending jobs (`status = 'processing'`, 300-second worker lease).
    3. Sends HTML + plain-text `AltBody` emails via **PHPMailer** over SMTP (`STARTTLS` or `SMTPS`). Supports optional `centralizedNotificationEmail` routing for non-assignment staff notifications.
    4. Retries failed deliveries up to **5 attempts** using exponential backoff: $\text{delay} = \min(300,\ 15 \times 2^{\max(0, \text{attempts}-1)})$ seconds (`15s`, `30s`, `60s`, `120s`, `240s`), marking exhausted jobs as `failed` with truncated `last_error`.
    5. Automatically purges `sent` queue rows older than **30 days**.

- **FR-NOT-03 (Email Test & Diagnostics Tools):**
  - *Routes:* `/staff/email-test`, `/staff/email-diagnostics`.
  - *Behavior:* Provides authenticated diagnostic pages to verify SMTP configuration readiness and send live test notifications.

---

### 3.15 Executive Analytics, Tasks Monitoring, and Accomplished Reports (`FR-DIR`)

- **FR-DIR-01 (Overview Dashboard):**
  - *Route:* `GET /staff`.
  - *Behavior:* Renders campus-by-campus SVG bar charts comparing registered students, ID requests, and institutional accounts, paired with live queue summary counters.

- **FR-DIR-02 (Tasks Monitoring):**
  - *Route:* `GET /staff/tasks-monitoring` (`group:ict_director`).
  - *Behavior:* Tracks all staff-assigned tasks across the university with per-staff tabs and filters for task state (`active`, `completed`, `all`), month, and year (5-year window).

- **FR-DIR-03 (Accomplished Reports):**
  - *Route:* `GET /staff/accomplished-reports` (`group:ict_director`).
  - *Behavior:* Aggregates all finished staff assignments (`completed`/`rejected` repairs and institutional email tickets; `released`/`rejected`/`cancelled` ID and replacement tickets) grouped by staff member for performance review and print output.

---

### 3.16 System Administration, Settings, and Audit Activity Logging (`FR-ADM`)

- **FR-ADM-01 (Staff User Administration):**
  - *Routes:* `GET /staff/users`, `POST /staff/users`, `POST /staff/users/{id}/edit`, `POST /staff/users/{id}/delete` (`admin`, `ict_director`, `chief_ict`, `chief_mis`, `superstaff`).
  - *Rules:*
    - Creates and edits staff accounts across configured roles, enforcing Shield password strength checks and unique email identities.
    - Requires a valid `campus_id` when assigning `registrar` or `cashier` roles.
    - Allows optional `supervisor_user_id` binding to active `triads`, `chief_ict`, or `chief_mis` users.
    - Prevents an administrator from demoting or deactivating their own currently signed-in account.
    - Permanent deletion cascades/nullifies dependent references (`task_assignments`, `assignment_history`, `notifications`, `status_logs`, `staff_profiles`, and foreign staff pointers on operational records) inside an atomic transaction.

- **FR-ADM-02 (Global Portal Settings):**
  - *Routes:* `GET /staff/settings`, `POST /staff/settings` (`group:admin`).
  - *Configurable Keys:*
    - `replacement_fee` (required decimal; seeded default: `100`).
    - `release_offset_months` (required integer; seeded default: `1`).
    - `email_domain` (required string, max 100 chars; seeded default: `sksu.edu.ph`).

- **FR-ADM-03 (Automated Activity Logging & CSV Audit Export):**
  - *Routes:* `GET /staff/activity-logs`, `GET /staff/activity-logs/export`.
  - *Behavior:* `ActivityLogFilter` automatically records every authenticated HTTP response (`viewed`, `submitted`, `updated`, `deleted`, `accessed`) along with explicit domain events (e.g., Google sign-in), capturing `user_id`, `action`, `module`, `record_id`, `description`, `ip_address`, `user_agent`, and `created_at`. Supervisory/admin roles (`superadmin`, `admin`, `ict_director`, `triads`, `chief_ict`, `chief_mis`, `superstaff`) can filter and export logs across all users (paginated at 50 rows/page); regular staff see and export only their own activity.

- **FR-ADM-04 (Public Compliance Policy Pages):**
  - *Routes:* `/privacy-policy`, `/terms-and-conditions`, `/cookie-policy`, `/refund-policy`.
  - *Behavior:* Publishes institutional notices regarding personal data processing, essential cookies, and cashier fee/refund rules.

---

## 4. Non-Functional Requirements

### 4.1 Performance Requirements (`NFR-PERF`)

- **NFR-PERF-01 (Non-Blocking Request Handling):** Web form submissions and status transitions shall not block on external SMTP server handshakes; all workflow emails must be enqueued in MySQL (`< 50 ms` local insert) and delivered asynchronously by the background worker.
- **NFR-PERF-02 (Bounded Batch Sizes):** Roster spreadsheet imports shall be capped at **10 MB** and **500 student rows** per upload; bulk queue mutations and bulk supervisor assignments shall be capped at **100 records** per request; email worker batches shall process **1 to 100 jobs** per cycle (default 25, 1-second idle sleep in `--watch` mode).
- **NFR-PERF-03 (Indexed Query Execution):** High-cardinality lookup columns (`reference_no`, `request_no`, `ref_no`, `[student_no, campus_id]`, `requester_user_id`, `[status, deleted_at, created_at]`, `[user_id, is_read, created_at]`, `[status, available_at, id]`) shall maintain composite/unique B-tree indexes to keep queue loads and reference lookups responsive as historical volume grows.
- **NFR-PERF-04 (Paginated Audit Logs):** Activity log queries shall paginate at **50 records per page** on the server while supporting filtered streaming CSV export.

### 4.2 Security and Data Privacy Requirements (`NFR-SEC`)

- **NFR-SEC-01 (Transport & Session Security):** `ForceHTTPS` filter is wired into the required filter pipeline. The `ci_session` cookie (2-hour lifetime) and optional `remember` cookie (30-day lifetime) shall enforce `HttpOnly` and `SameSite=Lax`, and automatically assert the `Secure` attribute when `CI_ENVIRONMENT=production`.
- **NFR-SEC-02 (CSRF Protection):** Global CSRF validation (`Config\Filters::$globals`) shall protect all state-changing HTTP requests. Client-side JavaScript (`window.fetch` wrapper in `layouts/base.php`) automatically attaches the CSRF header (`meta[name="csrf-header"]` / `meta[name="csrf-hash"]`) only to same-origin `POST`, `PUT`, `DELETE`, and `PATCH` requests.
- **NFR-SEC-03 (Private Media Storage):** Uploaded student ID photos (`writable/private/id-photos`) and imported roster files (`writable/uploads/account-batches`) shall never be stored beneath `public/` or exposed via direct static web-server URLs; writable directories must never use world-writable (`0777`) permissions.
- **NFR-SEC-04 (High-Entropy Reference Tokens):** Publicly trackable ticket references shall embed **64 bits** of cryptographic randomness (`random_bytes(8)`), and registration link tokens shall embed **192 bits** (`random_bytes(24)`), mitigating sequential enumeration.
- **NFR-SEC-05 (OAuth & Account Binding Integrity):** Google OAuth sign-in shall verify cryptographic OAuth `state`, OpenID JWT signatures, `email_verified`, and the `@sksu.edu.ph` domain suffix, and permanently bind `users.google_id` on first sign-in to prevent account takeover.
- **NFR-SEC-06 (Multi-Tenant Campus & Client Isolation):** Queries for Registrars and Cashiers shall always filter by `staff_profiles.campus_id`; client queries shall always filter by `requester_user_id = auth()->id()`; XSS output escaping (`esc()` / `htmlspecialchars()`) shall be applied across views and HTML emails.

### 4.3 Usability and Accessibility Requirements (`NFR-USA`)

- **NFR-USA-01 (Web Accessibility Alignment):** Shared layouts shall provide a keyboard-accessible "Skip to main content" link (`.skip-link`), high-contrast `:focus-visible` outlines (`3px solid #123c2b`), semantic `<label>` and `<fieldset>/<legend>` associations, ARIA attributes on navigation drawers and modals, and `prefers-reduced-motion: reduce` support in alignment with **WCAG 2.0 / DICT MC 2017-004**.
- **NFR-USA-02 (Responsive Mobile-to-Desktop Design):** All public, client, and staff workspaces shall adapt cleanly across desktop (`1440px+`), tablet (`900px`), mobile (`640px` slide-out navigation drawer), and compact handset (`380px`) viewports.
- **NFR-USA-03 (Progressive Enhancement):** Searchable dropdowns (**Select2**) and toast/modal feedback (**SweetAlert2**) shall degrade gracefully to native HTML `<select>` controls and standard browser alerts/confirmations if external CDN scripts are unreachable.
- **NFR-USA-04 (Smart Form Pre-Population):** Returning signed-in `requester` users shall have their institutional email, name, student number, campus, office, and contact number pre-filled from their most recent portal submissions.

### 4.4 Reliability, Availability, and Fault Tolerance (`NFR-REL`)

- **NFR-REL-01 (Atomic Database Transactions):** Multi-table operations (public registration + client account creation, task assignment/reassignment/rerouting, status transitions + status logs, batch account imports, permanent staff deletion) shall execute inside explicit database transactions with full rollback on error.
- **NFR-REL-02 (Non-Destructive Operational Archiving):** Operational entities (`id_requests`, `registration_links`, `account_batches`, `accounts`, `repair_requests`, `institutional_email_requests`, `reset_requests`, `task_assignments`, `notifications`) shall use soft deletes (`deleted_at`) rather than hard deletion to preserve historical integrity.
- **NFR-REL-03 (Resilient Email Queue Recovery):** Stalled `processing` email jobs whose worker lease exceeds **300 seconds** shall automatically return to `pending` (if `attempts < 5`) or transition to `failed` (if `attempts >= 5`). Notification failures during status transitions are caught and logged without rolling back completed business state transitions.

### 4.5 Scalability and Maintainability (`NFR-SCAL`)

- **NFR-SCAL-01 (Horizontal Web Tier Scalability):** The application supports multi-node horizontal scaling behind an **Nginx** `least_conn` reverse proxy (`deploy/nginx/ict-load-balancer.conf.example`) by switching sessions to `CodeIgniter\Session\Handlers\DatabaseHandler` (`ci_sessions` table), configuring exact trusted load-balancer IPs in `app.proxyIPs`, and mounting a shared private `writable/` volume across nodes.
- **NFR-SCAL-02 (Container & Host Portability):** The codebase runs identically on Windows/XAMPP, Linux Apache/Nginx hosts, shared cPanel-style hosting (honoring `app.indexPage = 'index.php'` via `site_url()`), and Docker Compose (`php:8.2-apache` + `mysql:8.4` with healthchecks).
- **NFR-SCAL-03 (Modular Code Standards):** Business rules reside in typed `App\Services\*` classes (`declare(strict_types=1)`), schema changes are versioned in `App\Database\Migrations\*`, and CLI maintenance tasks are exposed via `php spark` commands.

---

## 5. External Interfaces and Constraints

### 5.1 User Interfaces

1. **Public Portal UI (`/`, `/id`, `/register/{token}`, `/track`, `/privacy-policy`, etc.):** SKSU emerald-green themed responsive interface featuring hero landing cards, dynamic single-page request picker, inline validation banners, and timeline tracker.
2. **Client Workspace UI (`/client/requests`, `/client/notifications`):** Dedicated requester navigation bar (`My Requests`, `Submit Request`, `Notifications` with live unread badge) and request detail cards showing assigned ICT staff/supervisors.
3. **Role-Adaptive Staff Workspace UI (`/staff/*`):** Top navigation bar and account menu dynamically tailored per role (`Triads` &rarr; Request Supervision; `ICT Director` &rarr; Overview, Accomplished Reports, Tasks Monitoring, Staff Accounts; `SuperStaff` / `Chiefs` &rarr; Overview, Queues, My Staff; `Operational Staff` / `Registrar` / `Cashier` &rarr; Overview, permitted queues, My Tasks, Notifications, Activity Logs). Includes standardized filter bars, bulk-action toolbars, and native `<dialog class="modal">` dialogs.
4. **Print Interfaces (`@media print` & Dedicated Print Views):**
   - `/repair-request/{reference}/print` — Formal SKSU Service Request Form with client details, service checkboxes, diagnosis checklist, assessment block, and client conforme signature lines.
   - `/staff/replacements/{id}/receipt` — Printable Official Receipt for lost-ID replacement payments.
   - Global `@media print` table stylesheet (`components/print_letterhead`) that strips navigation/buttons/modals and formats any queue or report table with official university letterhead for physical printing.

### 5.2 Hardware Interfaces

- **Smartphones / QR Scanners:** Students scan PNG QR codes generated at `/staff/links/{id}/qr` using mobile device cameras to open campus registration URLs.
- **Office Laser / Inkjet / Receipt Printers:** Used via standard browser print dialogs (`Ctrl+P`) to print ICT Service Request Forms, Cashier Official Receipts, and Accomplished Reports.
- **PVC ID Card Printers:** Interface indirectly via exported `id-production.csv` files and private student ID photographs stored under `writable/private/id-photos`.

### 5.3 Software and API Interfaces

| Interface / Component | Library / Protocol | Purpose in System |
| :--- | :--- | :--- |
| **Database Engine** | MySQL 8.4 (`mysqli` / `PDO_MySQL`) | Primary relational store for operational records, RBAC tables, `ci_sessions`, and `email_notification_queue` (SQLite3 supported for PHPUnit dev tests). |
| **Google Identity Platform** | `google/apiclient` `^2.20` (OAuth 2.0 / OIDC) | Authenticates verified `@sksu.edu.ph` staff and client accounts via `/auth/google` and `/auth/google/callback`. |
| **SMTP Mail Infrastructure** | `phpmailer/phpmailer` `^7.2` (SMTP + STARTTLS/SSL) | Delivers queued HTML and plain-text assignment, routing, and status update emails. |
| **Google Workspace Admin Console** | CSV Import Specification | Consumes bulk and individual provisioning CSV files exported from `/staff/accounts/{id}/export` and `/staff/accounts/individual`. |
| **Spreadsheet Processor** | `phpoffice/phpspreadsheet` `^5.0` | Parses `.csv`/`.xlsx` student section rosters and generates `.xlsx`/`.csv` import templates and ID production exports. |
| **QR Code Generator** | `endroid/qr-code` `^6.0` (GD PNG Writer) | Generates `600x600` PNG QR codes for campus registration links. |
| **Frontend UI Libraries** | Local `Select2` + jsDelivr CDN `SweetAlert2 v11` | Provides searchable `<select>` dropdowns and non-blocking toast/modal confirmations with native HTML fallbacks. |

### 5.4 Communications Interfaces

- **HTTP / HTTPS:** All browser traffic uses HTTP/1.1 or HTTP/2 over TLS in production (`app.forceGlobalSecureRequests = true`). Reverse-proxy deployments pass `X-Forwarded-For` and `X-Forwarded-Proto` exclusively from trusted IPs listed in `app.proxyIPs`.
- **AJAX / JSON Endpoints:** Asynchronous operations (`/staff/task-assignment/*`, `/staff/my-task/take`, `/staff/my-task/route`, `/staff/my-staff/*`, `/staff/notifications/*`) exchange UTF-8 JSON payloads protected by session cookies and `X-CSRF-TOKEN` headers.
- **SMTP:** Outbound TCP port `587` (`STARTTLS`) or `465` (`SMTPS`) from the background worker host to the configured institutional SMTP relay.

### 5.5 Regulatory, Legal, and Institutional Constraints

1. **Philippine Data Privacy Act of 2012 (Republic Act No. 10173 & IRR):** Student enrollment records, contact numbers, institutional emails, and ID photographs constitute personal and potentially sensitive personal information. Forms must display privacy notices prior to collection, enforce purpose limitation, and restrict photo/data access to authorized staff. Formal Data Protection Officer (DPO) approval is required before removing draft markers on public policy pages.
2. **Philippine Web Accessibility Policy (DICT Memorandum Circular No. 2017-004 / WCAG 2.0):** As a state university e-service portal, public forms and navigation must maintain keyboard accessibility, focus visibility, text alternatives, and sufficient contrast.
3. **National Archives of the Philippines Act (Republic Act No. 9470):** As a State University and College (SUC), operational records are public records; permanent disposal/purging schedules must align with SKSU Records Office authorization rather than ad-hoc hard deletion (hence soft-delete archiving is enforced across operational tables).
4. **Ease of Doing Business Act (Republic Act No. 11032 — Citizen's Charter):** Published replacement fees (seeded at ₱100 configurable default), documentary requirements, and processing timelines must match SKSU's approved Citizen's Charter.
5. **Commission on Audit (COA) Government Accounting Rules:** Official receipt numbers and replacement fee collections recorded in the portal reflect physical cashier collections and do not replace COA-mandated accountable forms where required by university accounting procedure.
6. **Intellectual Property Code (Republic Act No. 8293):** University and college seals/logos (`sksu.png`, `ccslogo.png`, `ict.png`) remain institutional marks of SKSU, distinct from the MIT-licensed application code.

### 5.6 Technical, Operational, and Budgetary Constraints

- **Runtime & Extension Requirements:** Requires **PHP 8.2 or higher** (noting PHP 8.2 reaches upstream EOL on December 31, 2026; upgrading to PHP 8.3/8.4 is recommended for ongoing security patches) with `intl`, `mbstring`, `gd` (with FreeType & JPEG), `zip`, `xml`, `json`, `curl`, and `mysqlnd`/`pdo_mysql` extensions enabled.
- **Web Server Document Root Constraint:** Apache or Nginx must point its `DocumentRoot` to the `public/` directory so `app/`, `vendor/`, `writable/`, and `.env` remain inaccessible from the web.
- **Security Advisory Constraint (No Dompdf):** Server-side PDF generation via Dompdf is explicitly prohibited in `composer.json` while upstream security advisories remain unresolved; all printable artifacts must use browser print stylesheets (`public/assets/css/print.css` and `@media print`).
- **Background Worker Constraint:** Reliable email delivery requires either Windows Task Scheduler (`scripts/install-email-worker-task.ps1`) on Windows/XAMPP hosts or a minute-level `crontab` entry (`deploy/cron/email-notifications`) on Linux hosts executing `php spark email:queue`.
- **Zero-Gateway Budget Constraint:** The portal is designed to operate on existing university server/shared-hosting infrastructure, institutional Google Workspace OAuth credentials, and institutional SMTP relays without recurring third-party SaaS payment gateway or SMS API fees.
