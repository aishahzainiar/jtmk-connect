# JTMK CONNECT V3.0: Planning Report

Prepared 4 December 2026 in response to Section 24 of the master prompt. **No application code has been written.** Phase 1 starts only after your approval.

> **Decision, 4 December 2026:** development runs on **Laragon** on this PC. **Docker Compose** is kept for production and for automated checks. This replaces the parts of Section 2A and Rule 21 of the master prompt that require Docker for development. The Docker production requirements are unchanged.

Companion files:

- [wireframes.html](wireframes.html): mobile and desktop wireframes for every module (open in a browser)
- [diagrams/](diagrams/): the diagrams in this report as SVG images

---

## Decisions needed from you

Every question has a recommended default. If you reply "approved with defaults", I will use the defaults.

### Needed before Phase 1

| #   | Question                                                                                                                                                                                 | Recommended default                                                                                                                                                                               |
| --- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Q1  | **Laragon 8 is not free for commercial use.** Non-commercial use is allowed without a licence, with a reminder popup. Does building an internal system for PSIS count as non-commercial? | Check the [Laragon EULA](https://laragon.org/eula) or ask Laragon. If a licence is needed, buy one, or run the same PHP and MySQL programs without the Laragon application. They are open source. |
| Q2  | **PHP 8.3 cannot run the current versions of three required packages** (activity log, backup and Pest all need 8.4+). Use PHP 8.5 instead?                                               | Yes, **PHP 8.5**. It satisfies your "8.3 or newer".                                                                                                                                               |
| Q3  | **Ziggy or Wayfinder for routes in React?** You asked for Ziggy. The official React starter kit now ships with Wayfinder.                                                                | **Wayfinder**. It is already wired in and gives type-checked routes. Running both means two ways to do one job.                                                                                   |
| Q4  | May I run `git init` in this folder? It is not a repository yet.                                                                                                                         | Yes, local only. Nothing is pushed anywhere unless you ask.                                                                                                                                       |

### Needed before Phase 2 or 3

| #   | Question                                                                                                                                                               | Recommended default                                                                                                                                                                                                                     |
| --- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Q5  | Does the old Supabase project hold data to bring across (staff list, attendance)?                                                                                      | Start clean. If there is data, you export CSV and I propose a mapping for approval.                                                                                                                                                     |
| Q6  | **Should WhatsApp messages name people under "CUTI SAKIT"?** Section 10 shows this, but Section 19 says not to publish sensitive medical information through WhatsApp. | List them under a general **"CUTI"** heading. Super Admin can switch to the separate heading.                                                                                                                                           |
| Q7  | What should normal staff see for a colleague on medical leave?                                                                                                         | Show them as **"Cuti"**, merged with all other leave. This departs from Section 6, which defaults to hiding them. Hiding leaks more: the cards stop adding up to total staff, so anyone can work out how many people are on sick leave. |
| Q8  | How should someone with only a _pending_ record be counted? Section 6 would count them as both present and pending.                                                    | Count them **only** as "Belum disahkan", so the cards always add up to total staff.                                                                                                                                                     |
| Q9  | Is half-day leave used?                                                                                                                                                | Not in the first release. Leave is whole-day.                                                                                                                                                                                           |
| Q10 | What are the working days, and who enters public holidays?                                                                                                             | Monday to Friday. Admin enters holidays in the Calendar.                                                                                                                                                                                |
| Q11 | May Admins invite Staff users, or only Super Admin?                                                                                                                    | Super Admin only. It is a separate permission, so it can be granted later.                                                                                                                                                              |
| Q12 | Two-factor login for Super Admin and Admin?                                                                                                                            | Required for both. The starter kit already supports it.                                                                                                                                                                                 |

### Needed before deployment

| #   | Question                                                                                       | Recommended default                                                     |
| --- | ---------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------- |
| Q13 | Can PSIS ICT provide a server, a subdomain and SMTP? Is an outside VPS allowed for staff data? | Ask first. It may remove most costs and settles where the data is held. |
| Q14 | Where should off-server backups go, and who keeps the encryption password?                     | Storage controlled by PSIS. Two named people hold the password.         |
| Q15 | How long are attendance, audit and import records kept?                                        | No automatic deletion until PSIS confirms its policy.                   |

**Please also supply:** the official JTMK logo (SVG or large PNG), the list of units and designations, and one real Excel file the secretary uses today, with names changed.

---

## 1. Existing workspace audit

| Item                                        | Finding                                                                                                                | Effect                                                                                                          |
| ------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------- |
| Project folder                              | Contained only the master prompt. No Laravel project, `.env` or Git repository.                                        | New build. No code to reuse.                                                                                    |
| Master prompt filename                      | You named `JTMK_CONNECT_Master_Prompt_Laravel.md`. The actual file is `JTMK_CONNECT_V3_Master_Prompt_Laravel.md`.      | I used the latter, the only file present.                                                                       |
| Docker and WSL 2                            | Not installed                                                                                                          | Not needed on this PC. Docker runs on the server and in automated checks.                                       |
| CPU virtualisation                          | Enabled in firmware                                                                                                    | Ready                                                                                                           |
| Memory                                      | 8 GB class (7.7 GB usable), about 0.8 GB free when checked                                                             | Workable with Laragon, which is much lighter than Docker with WSL 2. Close heavy applications while developing. |
| Free disk on C:                             | About 168 GB                                                                                                           | Enough                                                                                                          |
| Laragon                                     | 8.0, with PHP 8.1 and 8.3, MySQL 8.4.3, Node 22.12, Nginx, Apache and Mailpit                                          | Used for development. **PHP 8.5 must be added.**                                                                |
| Other host tools                            | `php` in a terminal runs `C:\php` (PHP 8.1). `node` runs 20.17, too old for the current Vite (needs 20.19+ or 22.12+). | The project must use Laragon's PHP 8.5 and Node 24. See "Development setup" in Section 3.                       |
| Ports 80, 443, 3306, 5173, 8000, 8025, 8080 | Nothing listening                                                                                                      | No conflicts. Laragon uses 80 and 3306 when started.                                                            |

## 2. Existing data sources

| Source                          | Status                                             | Proposal                                                                              |
| ------------------------------- | -------------------------------------------------- | ------------------------------------------------------------------------------------- |
| Old Supabase project            | Not accessed. I hold no credentials and need none. | See Q5. It will not be modified.                                                      |
| Secretary's Excel files         | Not in the workspace                               | One anonymised sample, used to design the import wizard                               |
| Units, designations, staff list | Not in the workspace                               | Imported through the normal Excel wizard in Phase 4, or entered manually from Phase 3 |

If Supabase data is wanted:

1. You export the tables to CSV from the Supabase dashboard (read-only).
2. I present a column-by-column mapping and a list of problem rows.
3. You approve the mapping.
4. An Artisan command runs with `--dry-run` first, then for real inside a transaction. It never overwrites existing rows.

Old passwords are not migrated. Every user receives a new invitation.

---

## 3. System architecture

One Laravel application. Laravel handles routing, login, permissions, validation and data. React renders pages through Inertia.

```mermaid
flowchart TB
    U["Phone or desktop browser (PWA)"]
    subgraph PROD["Production server: Docker Compose"]
        C["caddy: HTTPS"]
        W["web: Nginx"]
        A["app: PHP-FPM 8.5, Laravel"]
        Q["queue: queue:work"]
        S["scheduler: schedule:work"]
        D[("db: MySQL 8.4")]
        F[("storage volume: private files")]
    end
    X["SMTP provider"]
    B[("Off-server encrypted backups")]
    U -->|HTTPS| C --> W
    W -->|FastCGI| A
    A --> D
    A --> F
    Q --> D
    Q --> F
    S --> D
    S --> F
    Q --> X
    S --> B
    subgraph DEV["Development PC: Laragon"]
        LW["Nginx or Apache"]
        LP["PHP 8.5, Laravel"]
        LD[("MySQL 8.4")]
        LV["Vite dev server, Node 24"]
        LM["Mailpit: test inbox"]
    end
    T["Developer browser"]
    T --> LW --> LP --> LD
    T -.->|"hot reload"| LV
    LP -.-> LM
```

**Inside Laravel:** Route → middleware (logged in, active, permission) → Form Request (validation and authorisation) → thin Controller → Action or Service (business rules, transaction) → Model → Resource (chooses fields for this role) → Inertia page.

Manual entry and Excel import both call the same `SaveAttendanceRecord` action, so they cannot drift apart.

### Development setup (Laragon)

| Need                      | How                                                                                                                                                                                                                                                            |
| ------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| PHP 8.5                   | Extract the official Windows x64 build into `C:\laragon\bin\php`, then select it in the Laragon menu. Enable `curl`, `exif`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `sodium` and `zip`. Existing versions stay for your other projects. |
| Node 24 LTS               | Extract into `C:\laragon\bin\nodejs`, then select it in Laragon                                                                                                                                                                                                |
| Database                  | Laragon's MySQL 8.4, with separate `jtmk_connect` and `jtmk_connect_test` databases. Tests never touch the development data.                                                                                                                                   |
| Terminal                  | Project commands run through `scripts/jtmk.ps1`. It uses the Laragon PHP and Node explicitly and stops if the version is wrong, so `C:\php` (8.1) cannot be used by accident.                                                                                  |
| Queue, scheduler and Vite | `scripts/jtmk.ps1 dev` starts all three together. They are not automatic as they would be in containers.                                                                                                                                                       |
| Email testing             | Laragon's Mailpit                                                                                                                                                                                                                                              |

### Keeping development and production the same

Docker cannot be run on this PC, so differences must be caught elsewhere:

- **Automated checks on GitHub Actions** for each push: run the tests on Linux with PHP 8.5 and MySQL 8.4, then build the production images and confirm they start. This needs the GitHub repository, and private repositories have a limited free monthly allowance.
- **Same versions:** PHP 8.5 and MySQL 8.4 in both places. `composer.lock` and `package-lock.json` are committed.
- **Test server:** a first deployment with demo data only, before any real staff data is entered.
- **Known Windows and Linux differences:** upper and lower case in filenames, file permissions and line endings. The Linux checks catch most of these.

### Versions

Checked against Packagist, npm, the starter kit repository and endoflife.date on 4 December 2026.

| Component                | Plan                     | Reason                                                                                                                             |
| ------------------------ | ------------------------ | ---------------------------------------------------------------------------------------------------------------------------------- |
| PHP                      | **8.5**                  | Security support to end of 2029. PHP 8.3 fails package requirements. PHP 8.4 would also work but leaves active support this month. |
| Laravel                  | **13** (13.45.0 current) | Latest stable. Security fixes to March 2028.                                                                                       |
| MySQL                    | **8.4 LTS**              | MySQL 8.0 reached end of life in April 2026. 8.4 is supported to 2032.                                                             |
| Node.js                  | **24 LTS**               | Supported to April 2028                                                                                                            |
| React, Inertia, Tailwind | 19, 3, 4                 | Versions used by the starter kit                                                                                                   |

### Packages to install

| Package                            | Current         | Purpose                                               |
| ---------------------------------- | --------------- | ----------------------------------------------------- |
| Official Laravel React starter kit | main            | Login, password reset, two-factor, layouts, shadcn/ui |
| spatie/laravel-permission          | 8.5             | Roles and permissions                                 |
| maatwebsite/excel                  | 4.0             | Excel import and export                               |
| barryvdh/laravel-dompdf            | 3.1             | PDF reports                                           |
| spatie/laravel-activitylog         | 5.1 (PHP 8.4+)  | Audit log                                             |
| spatie/laravel-backup              | 10.5 (PHP 8.4+) | Scheduled encrypted backups                           |
| pestphp/pest and Laravel plugin    | 5 (PHP 8.4+)    | Automated tests                                       |
| recharts, date-fns, lucide-react   | current         | Charts, dates, icons                                  |
| vite-plugin-pwa                    | 2.0             | Manifest and service worker                           |

**Additions to your list, all free:**

| Package                    | Why                                         |
| -------------------------- | ------------------------------------------- |
| @fontsource-variable/inter | Self-hosted Inter font, with no font CDN    |
| league/flysystem-aws-s3-v3 | Only if backups go to S3-compatible storage |

**Left out:** SheetJS (`xlsx`). The wizard previews on the server, so it is not needed. The version on npm is also an old release with published vulnerabilities.

### Reused and new components

| Reused from the starter kit                      | Built new                                                                       |
| ------------------------------------------------ | ------------------------------------------------------------------------------- |
| Login, forgot/reset password, two-factor screens | Invitations, account deactivation, all department modules                       |
| shadcn/ui buttons, dialogs, forms, sidebar       | JTMK theme, bottom navigation, status badges, responsive list/table, filter bar |
| Profile and password pages                       | Attendance rules engine, import pipeline, announcement generator                |

**Removed from the starter kit:** public registration, the public welcome page, and the **"delete my account" feature**, which would let any user erase their own account and bypass the archive rules.

### Potential conflicts

| Conflict                                                                                                                                | Resolution                                                                                                                |
| --------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------- |
| Wayfinder runs `php artisan` while assets are built, but a plain Node image has no PHP.                                                 | Not an issue in Laragon. The production asset-build stage uses the PHP image with Node added.                             |
| The starter kit builds with `vite-plus`, a repackaged Vite. `vite-plugin-pwa` supports Vite 8 but may not have been tested with it.     | Tested early in Phase 1. Fallback: standard Vite 8.                                                                       |
| A service worker built into `/build/` cannot control the whole site by default.                                                         | Serve it from the site root.                                                                                              |
| The starter kit uses PHPUnit. You want Pest.                                                                                            | Switch to Pest during setup and keep the kit's tests.                                                                     |
| Laragon serves only projects inside its own web folder by default. This project is on the Desktop, in a folder with spaces in its name. | Run it with `php artisan serve`, or add a Laragon site pointing to this folder's `public`. The files do not need to move. |
| Phase 1 needs screens with seeded data, but migrations are in Phase 2.                                                                  | See the roadmap: a small set of core tables moves into Phase 1.                                                           |

---

## 4. Database ERD

```mermaid
erDiagram
    UNITS ||--o{ STAFF : has
    STAFF |o--o| USERS : "may log in as"
    STAFF ||--o{ ATTENDANCE_RECORDS : has
    ATTENDANCE_CATEGORIES ||--o{ ATTENDANCE_RECORDS : classifies
    IMPORT_BATCHES |o--o{ ATTENDANCE_RECORDS : created
    IMPORT_BATCHES ||--o{ IMPORT_ROWS : contains
    STAFF |o--o{ IMPORT_ROWS : "matched to"
    USERS ||--o{ IMPORT_BATCHES : uploads
    USERS ||--o{ ATTENDANCE_RECORDS : enters
    USERS ||--o{ INVITATIONS : sends
    STAFF |o--o{ INVITATIONS : "invited as"
    ANNOUNCEMENT_TEMPLATES |o--o{ ANNOUNCEMENTS : "used by"
    USERS ||--o{ ANNOUNCEMENTS : writes
    INFO_CATEGORIES |o--o{ INFO_CATEGORIES : "parent of"
    INFO_CATEGORIES ||--o{ INFO_ARTICLES : groups
    INFO_CATEGORIES |o--o{ DOCUMENTS : groups
    INFO_CATEGORIES |o--o{ CONTACTS : groups
    DOCUMENTS |o--o{ NOTICES : "attached to"
    USERS ||--o{ DOCUMENTS : uploads
    USERS ||--o{ NOTICES : authors
    USERS ||--o{ CALENDAR_EVENTS : creates
    USERS ||--o{ REPORT_EXPORTS : requests
    USERS |o--o{ ACTIVITY_LOG : causes
    TAGS ||--o{ TAGGABLES : labels
    DOCUMENTS ||--o{ TAGGABLES : has
    INFO_ARTICLES ||--o{ TAGGABLES : has
    USERS ||--o{ MODEL_HAS_ROLES : has
    ROLES ||--o{ MODEL_HAS_ROLES : assigned
    ROLES ||--o{ ROLE_HAS_PERMISSIONS : grants
    PERMISSIONS ||--o{ ROLE_HAS_PERMISSIONS : "granted by"

    USERS {
        bigint id PK
        bigint staff_id FK "nullable, unique"
        string name
        string email UK
        string password "hashed"
        boolean is_active
        timestamp last_login_at
        text two_factor_secret "encrypted"
    }
    STAFF {
        bigint id PK
        string staff_no UK
        string full_name
        string designation
        string position
        bigint unit_id FK
        string email
        string phone
        enum employment_status
        string photo_path
        timestamp deleted_at
    }
    UNITS {
        bigint id PK
        string name UK
        string code UK
        int sort_order
        boolean is_active
    }
    ATTENDANCE_CATEGORIES {
        bigint id PK
        string name UK
        string code UK
        enum kind "present, leave, movement"
        string colour
        string icon
        int sort_order
        int count_priority
        boolean is_sensitive
        boolean is_exclusive
        boolean include_in_whatsapp
        string wa_prefix
        string wa_suffix
        boolean is_active
    }
    ATTENDANCE_RECORDS {
        bigint id PK
        bigint staff_id FK
        bigint category_id FK
        date start_date
        date end_date
        time start_time "nullable"
        time end_time "nullable"
        string details "visible to staff"
        text private_remarks "admin only"
        enum status "confirmed, pending, cancelled"
        enum source "manual, import"
        bigint import_batch_id FK
        bigint created_by FK
        bigint verified_by FK
        timestamp verified_at
        timestamp deleted_at
    }
    IMPORT_BATCHES {
        bigint id PK
        enum type "staff, attendance"
        string original_name
        string stored_path
        json column_mapping
        json value_mapping
        enum status
        boolean update_existing
        int total_rows
        int processed_rows
        bigint created_by FK
        timestamp confirmed_at
    }
    IMPORT_ROWS {
        bigint id PK
        bigint batch_id FK
        int row_number
        json raw_data
        json clean_data
        enum status "valid, duplicate, conflict, invalid, saved"
        json errors
        bigint matched_staff_id FK
    }
    ANNOUNCEMENT_TEMPLATES {
        bigint id PK
        string name
        enum type
        string heading
        text body
        boolean is_default
        timestamp deleted_at
    }
    ANNOUNCEMENTS {
        bigint id PK
        bigint template_id FK
        enum type
        string title
        text body "final text"
        date announcement_date
        json options
        enum status "draft, prepared, handed_off, confirmed"
        timestamp handed_off_at
        timestamp confirmed_at
        bigint created_by FK
    }
    INFO_CATEGORIES {
        bigint id PK
        bigint parent_id FK
        string name
        string slug UK
        int sort_order
    }
    INFO_ARTICLES {
        bigint id PK
        bigint info_category_id FK
        string title
        string slug UK
        longtext body
        enum visibility
        enum status
        boolean is_pinned
        timestamp deleted_at
    }
    DOCUMENTS {
        bigint id PK
        bigint info_category_id FK
        string title
        text description
        string original_name
        string stored_path UK
        string mime_type
        bigint size_bytes
        enum visibility
        boolean is_important
        boolean is_pinned
        bigint uploaded_by FK
        timestamp deleted_at
    }
    CONTACTS {
        bigint id PK
        bigint info_category_id FK
        string name
        string phone
        string extension
        string email
        enum visibility
        timestamp deleted_at
    }
    NOTICES {
        bigint id PK
        string title
        text description
        enum category
        enum priority
        enum visibility
        enum status "draft, published, archived"
        datetime publish_at
        datetime expires_at
        boolean is_pinned
        bigint document_id FK
        bigint author_id FK
        timestamp deleted_at
    }
    CALENDAR_EVENTS {
        bigint id PK
        string title
        text description
        enum type "includes public_holiday"
        datetime start_at
        datetime end_at
        boolean is_all_day
        string location
        enum visibility
        bigint created_by FK
        timestamp deleted_at
    }
    INVITATIONS {
        bigint id PK
        string email
        string role
        bigint staff_id FK
        string token_hash UK
        timestamp expires_at
        timestamp accepted_at
        timestamp revoked_at
        bigint invited_by FK
    }
    REPORT_EXPORTS {
        bigint id PK
        bigint user_id FK
        string type
        json filters
        enum status
        string stored_path
        timestamp expires_at
    }
    SETTINGS {
        bigint id PK
        string key UK
        json value
        bigint updated_by FK
    }
    ACTIVITY_LOG {
        bigint id PK
        bigint causer_id
        string event
        string subject_type
        bigint subject_id
        string ip_address
        json old_values
        json new_values
        timestamp created_at
    }
    TAGS {
        bigint id PK
        string name UK
    }
    TAGGABLES {
        bigint tag_id FK
        bigint taggable_id
        string taggable_type
    }
    ROLES {
        bigint id PK
        string name UK
    }
    PERMISSIONS {
        bigint id PK
        string name UK
    }
    MODEL_HAS_ROLES {
        bigint role_id FK
        bigint model_id
        string model_type
    }
    ROLE_HAS_PERMISSIONS {
        bigint role_id FK
        bigint permission_id FK
    }
```

The diagram shows the important columns. Except for pure link tables, tables also have `created_at` and `updated_at`. `ACTIVITY_LOG` shows the logical fields; exact column names follow the installed package version. Laravel's own tables (sessions, jobs, failed_jobs, cache, password_reset_tokens) are standard.

**Tables I added to your proposal**

| Table               | Why                                                                                |
| ------------------- | ---------------------------------------------------------------------------------- |
| `tags`, `taggables` | Section 12 asks for tags                                                           |
| `contacts`          | Important Contacts need searchable numbers and extensions, not free text           |
| `report_exports`    | Tracks queued exports, so the user can see progress and download the finished file |

**Design choices**

- **Two text fields on attendance.** `details` (such as a course title) may be shown to staff. `private_remarks` never leaves the admin screens. One mixed field would eventually leak something private.
- **No MC uploads.** The system has no field for medical certificates or diagnoses. Data that is not collected cannot leak.
- **Staff ID is stored as `staff_no`**, because `staff_id` is the foreign key name everywhere else.
- **Calendar does not copy attendance.** It reads leave and movements live from `attendance_records`.
- **Remembered column mapping** comes from the user's latest batch, so no extra table is needed.
- **Dates** are plain `DATE` values and the application runs on `Asia/Kuala_Lumpur`, so "today" is always the Malaysian date.

**Indexes and constraints**

| Table                    | Index or constraint                                                                                                                    |
| ------------------------ | -------------------------------------------------------------------------------------------------------------------------------------- |
| attendance_records       | `(staff_id, start_date, end_date)`, `(status, start_date, end_date)`, `(category_id, start_date)`, check that `end_date >= start_date` |
| staff                    | unique `staff_no`; indexes on `full_name`, `unit_id`, `designation`, `employment_status`                                               |
| notices                  | `(status, publish_at, expires_at)`                                                                                                     |
| calendar_events          | `(start_at, end_at)`, `type`                                                                                                           |
| import_rows              | unique `(batch_id, row_number)`; index `(batch_id, status)`                                                                            |
| documents, info_articles | `(info_category_id, visibility)`                                                                                                       |
| Foreign keys             | Restrict deletion for staff, categories and users. Cascade only from batch to its rows and from tag to its links.                      |

**Main validation rules**

| Record      | Rules                                                                                                                                    |
| ----------- | ---------------------------------------------------------------------------------------------------------------------------------------- |
| Staff       | `staff_no`, name and unit required; `staff_no` unique, including archived staff; valid email format                                      |
| Attendance  | Active staff and category; end date not before start; both times or neither; end time after start time; times allowed only for movements |
| Notice      | Title and description required; expiry after publication                                                                                 |
| Document    | Allowed extension **and** matching file content; size limit; generated filename                                                          |
| Invitation  | Valid email with no existing account and no open invitation                                                                              |
| Import file | XLSX, XLS or CSV, 5 MB by default, with row and column limits                                                                            |

---

## 5. Role and permission matrix

✅ allowed · ❌ denied · 🔶 limited, see note

| Permission                                                    | Super Admin | Admin | Staff |
| ------------------------------------------------------------- | :---------: | :---: | :---: |
| `dashboard.view`                                              |     ✅      |  ✅   | 🔶 1  |
| `staff.view`                                                  |     ✅      |  ✅   | 🔶 2  |
| `staff.create`, `staff.update`, `staff.archive`               |     ✅      |  ✅   |  ❌   |
| `staff.export`                                                |     ✅      |  ✅   |  ❌   |
| `attendance.view`                                             |     ✅      |  ✅   | 🔶 1  |
| `attendance.view-sensitive`                                   |     ✅      |  ✅   |  ❌   |
| `attendance.create`, `attendance.update`, `attendance.cancel` |     ✅      |  ✅   |  ❌   |
| `attendance.verify` (resolve conflicts)                       |     ✅      |  ✅   |  ❌   |
| `imports.view`, `imports.create`, `imports.confirm`           |     ✅      |  ✅   |  ❌   |
| `announcements.view`, `.create`, `.update`, `.share`          |     ✅      |  ✅   | ❌ 3  |
| `templates.manage`                                            |     ✅      |  ✅   |  ❌   |
| `info.view`                                                   |     ✅      |  ✅   | 🔶 4  |
| `info.manage`                                                 |     ✅      |  ✅   |  ❌   |
| `documents.view`, `documents.download`                        |     ✅      | 🔶 4  | 🔶 4  |
| `documents.upload`, `.update`, `.archive`                     |     ✅      | 🔶 4  |  ❌   |
| `notices.view`                                                |     ✅      |  ✅   | 🔶 4  |
| `notices.manage`                                              |     ✅      |  ✅   |  ❌   |
| `calendar.view`                                               |     ✅      |  ✅   | 🔶 1  |
| `calendar.manage`                                             |     ✅      |  ✅   |  ❌   |
| `reports.view`, `reports.export`                              |     ✅      |  ✅   |  ❌   |
| `users.view`, `users.invite`, `users.deactivate`              |     ✅      | ❌ 5  |  ❌   |
| `users.manage-admins` (appoint, remove, change roles)         |     ✅      |  ❌   |  ❌   |
| `settings.manage`                                             |     ✅      |  ❌   |  ❌   |
| `audit.view`                                                  |     ✅      | ❌ 5  |  ❌   |

1. Confirmed records only. No private remarks. All leave types appear as one "Cuti" category, so medical leave cannot be singled out.
2. Name, position, unit, official email and official number. Not employment status or archived staff.
3. I read "view published announcements" for Staff as the **Notice Board**. WhatsApp drafts and history stay with administrators.
4. Filtered by visibility. Staff see "All Staff" only. Admin also sees "Admin Only". Super Admin sees everything.
5. Can be granted later without code changes. `users.manage-admins` cannot be granted to Admin.

**Protected rules, whatever the permissions say:** the last active Super Admin cannot be demoted or deactivated, checked inside a locked transaction. Nobody can change their own role.

---

## 6. Navigation structure

Menu labels come from translation files: Bahasa Melayu first, with English available.

**Desktop sidebar**

| Group       | Menu                         | Super Admin | Admin |  Staff  |
| ----------- | ---------------------------- | :---------: | :---: | :-----: |
| Utama       | Papan Pemuka                 |     ✅      |  ✅   |   ✅    |
|             | Direktori Staf               |     ✅      |  ✅   |   ✅    |
|             | Kehadiran & Pergerakan       |     ✅      |  ✅   | ✅ view |
| Komunikasi  | Hebahan Pintar               |     ✅      |  ✅   |         |
|             | Papan Notis                  |     ✅      |  ✅   |   ✅    |
|             | Hab Maklumat                 |     ✅      |  ✅   |   ✅    |
|             | Kalendar Jabatan             |     ✅      |  ✅   |   ✅    |
| Pentadbiran | Laporan & Analitik           |     ✅      |  ✅   |         |
|             | Pengurusan Pengguna          |     ✅      |       |         |
|             | Tetapan Sistem and Log Audit |     ✅      |       |         |

Excel import opens from Kehadiran, Direktori Staf and the dashboard quick actions. The top bar holds the page title, connection status, language and profile menu.

**Mobile bottom navigation**

| Role               | 1     | 2         | 3       | 4    | 5    |
| ------------------ | ----- | --------- | ------- | ---- | ---- |
| Super Admin, Admin | Utama | Kehadiran | Hebahan | Info | Lagi |
| Staff              | Utama | Kehadiran | Notis   | Info | Lagi |

"Lagi" opens the remaining authorised modules, the installation guide, profile and log out.

## 7. Wireframes

See [wireframes.html](wireframes.html). Each screen is drawn at phone and desktop size with the JTMK colours and Bahasa Melayu labels. All names and numbers in it are invented.

It covers login, dashboard (admin and staff), staff directory, attendance list, attendance form with a conflict, import wizard, smart announcement, templates, information hub, notice board, calendar, reports, user management, settings, audit log, and the offline and iPhone installation screens.

**Accessibility:** teal `#0D9488` with white text has a contrast ratio of about 3.7:1, below the 4.5:1 standard for normal text. Buttons with white text will use a darker teal, `#0F766E`. Your teal remains the accent colour. Status is always shown by text and icon as well as colour.

---

## 8. Folder structure

```text
JTMK CONNECT V3.0/
├── app/
│   ├── Actions/            One class per write: SaveAttendanceRecord, InviteUser ...
│   ├── Console/Commands/   jtmk:create-super-admin
│   ├── Enums/              RecordStatus, Visibility, CategoryKind ...
│   ├── Exports/  Imports/  Laravel Excel classes
│   ├── Http/
│   │   ├── Controllers/    Thin, one folder per module
│   │   ├── Middleware/     EnsureUserIsActive, SecurityHeaders, HandleInertiaRequests
│   │   ├── Requests/       Form Requests (authoritative validation)
│   │   └── Resources/      Role-aware field selection
│   ├── Jobs/               Queued imports and exports
│   ├── Messaging/          MessagingChannel interface, WhatsAppShareChannel
│   ├── Models/  Policies/
│   └── Services/           Attendance/, Import/, Announcement/, Reports/
├── database/               migrations/, factories/, seeders/ (seeders/Demo/ is dev only)
├── docker/                 php/, nginx/, caddy/, mysql/
├── docs/                   planning/, SETUP.md, DEPLOYMENT.md, BACKUP_RESTORE.md
├── lang/                   ms/, en/
├── resources/
│   ├── js/
│   │   ├── components/     ui/ (shadcn) and shared/ (JTMK design system)
│   │   ├── layouts/        Desktop sidebar, mobile bottom navigation
│   │   ├── pages/          One folder per module
│   │   └── hooks/ lib/ types/
│   ├── css/                Tailwind theme tokens
│   └── views/              Root template, PDF and mail templates
├── scripts/                jtmk.ps1 (development), deploy.sh (server)
├── tests/                  Feature/ per module, Feature/Permissions/, Unit/
├── compose.yaml  compose.prod.yaml  .github/workflows/
└── .dockerignore  .env.example
```

`scripts/jtmk.ps1` offers `dev`, `migrate`, `seed`, `test` and `logs`. It replaces the Makefile, which Windows cannot run by default. `compose.override.yaml` is not needed because development does not use Docker. No script will contain a command that deletes Docker volumes or wipes a database.

## 9. Migration and seeder plan

| Order | Migrations                                                                                      | Phase                                              |
| ----- | ----------------------------------------------------------------------------------------------- | -------------------------------------------------- |
| 1     | Laravel defaults, two-factor columns, permission tables                                         | 1                                                  |
| 2     | units, staff, `users.staff_id` and `users.is_active`, attendance_categories, attendance_records | 1                                                  |
| 3     | settings, invitations, activity_log                                                             | 2                                                  |
| 4     | import_batches, import_rows, then the `import_batch_id` link                                    | 4                                                  |
| 5     | announcement_templates, announcements                                                           | 5                                                  |
| 6     | info_categories, info_articles, documents, contacts, tags, taggables, notices                   | 6                                                  |
| 7     | calendar_events                                                                                 | 3, because working-day logic needs public holidays |
| 8     | report_exports                                                                                  | 4, shared by Excel exports and later reports       |

**Changed in Phase 1 (4 December 2026):** the tables in rows 3 (settings only), 5, 6 (without tags) and 7 were created in Phase 1, so every view-only screen reads real seeded rows. Their forms and workflows still arrive in the phases shown.

Migrations run in date order, and each phase adds its own files. A migration already run in production is never edited.

| Seeder                     | Content                                                       | Production?                                                                |
| -------------------------- | ------------------------------------------------------------- | -------------------------------------------------------------------------- |
| RolePermissionSeeder       | 3 roles and the matrix in Section 5                           | Yes                                                                        |
| AttendanceCategorySeeder   | 9 categories with colours and flags                           | Yes                                                                        |
| SettingSeeder              | Footer "- PKS JTMK -", medical leave visibility, working days | Yes                                                                        |
| AnnouncementTemplateSeeder | 8 default templates                                           | Yes                                                                        |
| InfoCategorySeeder         | Categories A to F                                             | Yes                                                                        |
| DemoSeeder                 | Invented staff, records, notices and one login per role       | **No.** It stops with an error unless the environment is local or testing. |

Production seeders can be re-run safely. They add what is missing and never reset values an administrator has changed.

---

## 10. Authorisation and security strategy

**Five layers on every request**

1. **Route middleware:** logged in, account active, has permission.
2. **Policy:** may this user act on _this_ record? This includes visibility levels and Super Admin protection.
3. **Form Request:** authorises again and validates every field.
4. **Query scope:** restricted rows are excluded in SQL, before counts and search results are produced. Otherwise a total could reveal a record the user is not allowed to see.
5. **Resource:** restricted fields are never put into page props.

A test will list every route and fail if any non-public route lacks an authorisation rule.

| Area              | Approach                                                                                                                                                |
| ----------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Accounts          | Registration removed. Invitation links are signed, single-use and expire after 72 hours; only a hash is stored.                                         |
| First Super Admin | `php artisan jtmk:create-super-admin`, with the password typed at a hidden prompt                                                                       |
| Deactivation      | Deletes the user's sessions and "remember me" token, and blocks login. Middleware also checks on each request.                                          |
| Rate limits       | Login, two-factor, invitation, password reset, import and export                                                                                        |
| Private files     | Outside the public folder, downloaded through a controller that runs the Policy each time. Original filename used only as a label.                      |
| Excel files       | Content check, size, row and column limits. Exported cells starting with `=`, `+`, `-` or `@` are neutralised to prevent formula injection.             |
| Article text      | Sanitised on the server. Templates use plain text replacement only, never Blade or PHP.                                                                 |
| Headers           | Content Security Policy with nonces, HSTS in production, no framing, `no-store` on logged-in pages                                                      |
| Shared devices    | Inertia history encryption, cleared at logout, so "Back" does not reveal old pages                                                                      |
| Audit log         | Model refuses update and delete, with no routes to do so, and the package's clean-up command is never scheduled. Passwords and tokens are never logged. |
| Containers        | Non-root, MySQL not published in production, no secrets in images                                                                                       |

**Known limit of the audit log:** "append-only" holds within the application. Someone with database administrator access could still alter it. Off-server backups provide a comparison copy.

**PDPA:** the design follows PDPA principles: collect little, restrict access, keep a trail, secure backups. The 2024 amendments added breach notification and data protection officer duties from June 2025 ([Baker McKenzie](https://insightplus.bakermckenzie.com/bm/data-technology/malaysia-personal-data-protection-amendment-act-2024-to-come-into-force)). Whether and how the Act applies to PSIS as a government institution is a question for PSIS, as are public-sector security rules. This report is not legal advice.

---

## 11. Attendance overlap rules (final proposal)

**When do two records overlap?** They belong to the same person and share at least one date. If both have times, the times must also overlap. A record without times covers the whole day. Touching times (09:00–10:00 and 10:00–11:00) do not overlap. Cancelled and archived records are ignored.

| #   | New or edited record                   | Existing confirmed record                   | Result                                                                             |
| --- | -------------------------------------- | ------------------------------------------- | ---------------------------------------------------------------------------------- |
| R1  | Same person, category, dates and times | Any status except cancelled                 | **Duplicate.** Not saved. Link to the existing record.                             |
| R2  | Leave                                  | Leave                                       | Saved as **Pending verification**                                                  |
| R3  | Movement                               | Movement, overlapping                       | Saved as **Pending verification**                                                  |
| R4  | Movement                               | Movement, times do not overlap              | Confirmed                                                                          |
| R5  | Leave                                  | Movement, or the reverse                    | **Both stay confirmed**, with a warning. Leave wins in counts, lists and WhatsApp. |
| R6  | Hadir di Pejabat                       | Leave or whole-day movement, or the reverse | Saved as **Pending verification**                                                  |
| R7  | Hadir di Pejabat                       | Timed movement, or the reverse              | Confirmed                                                                          |

- The existing confirmed record is never changed automatically.
- Confirming a pending record runs the rules again. It cannot be confirmed until the clash is fixed by editing or cancelling one record.
- **Editing** a confirmed record into a conflict shows a warning first. If the admin continues, that record becomes pending.
- Saving locks the staff row, so two admins working at the same moment cannot both create a confirmed record.
- Rules follow each category's `kind` and `is_exclusive` flag, so new categories need no code.

**One status per person per date.** The first match wins:

1. Confirmed leave
2. Confirmed whole-day movement
3. Confirmed timed movement (lowest `count_priority` if there are several)
4. Confirmed "Hadir di Pejabat"
5. Pending record only → **Belum disahkan**
6. No record → **Hadir di Pejabat**

Only staff with active employment status who are not archived are counted. On weekends and public holidays the dashboard shows "Hari tidak bekerja" instead of reporting everyone as present. The movement list still shows every movement, including a second meeting that day.

The dashboard cards include **Cuti Kecemasan** and **Lain-lain**, which Section 6 omits. Without them the cards would not add up to total staff.

Historical dates use the staff list as it is today. Counting past dates exactly would need join and leave dates for each person, which can be added if reports require it.

## 12. Excel import workflow

```mermaid
flowchart TD
    A["1. Upload XLSX, XLS or CSV"] --> B{"File checks pass?"}
    B -->|No| A1["Show reason"]
    B -->|Yes| C["2. Read on server, store rows in import_rows"]
    C --> D["3. Preview first rows"]
    D --> E["4. Map columns, last mapping pre-filled"]
    E --> F["5. Queued validation with progress"]
    F --> G["6. Match names, dates and categories"]
    G --> H["7. Summary: valid, duplicate, conflict, invalid"]
    H --> I{"Admin decision"}
    I -->|"Fix matches"| F
    I -->|"Cancel"| X["Nothing saved, history kept"]
    I -->|"Confirm"| J["8. Recheck and save in a transaction"]
    J --> K["9. Result, import history, rejected rows as Excel"]
```

| Step          | Rule                                                                                                                                               |
| ------------- | -------------------------------------------------------------------------------------------------------------------------------------------------- |
| Names         | Staff ID first, then exact name ignoring case, spacing and BIN/BINTI/A/L/A/P variants. Near matches are **suggested only**; the admin must choose. |
| Dates         | Excel date serials and DD/MM/YYYY. Never guesses MM/DD.                                                                                            |
| Categories    | Exact name or code, then spellings the admin has mapped, such as "CR" → Cuti Rehat                                                                 |
| Duplicates    | Checked against the database and within the file                                                                                                   |
| Conflicts     | Not saved unless the admin ticks "include as pending"                                                                                              |
| Updates       | Off by default. If enabled, old and new values are shown and confirmed separately. Importing never deletes.                                        |
| Saving        | All accepted rows save together or none do. Confirming twice does not import twice.                                                                |
| Rejected rows | Original columns plus a "Sebab Ralat" column, ready to correct and re-upload                                                                       |

## 13. WhatsApp announcement workflow

```mermaid
stateDiagram-v2
    [*] --> Draft: Generate from confirmed records
    Draft --> Draft: Edit text, choose categories
    Draft --> Prepared: Preview accepted
    Prepared --> Draft: Edit again
    Prepared --> HandedOff: Share, or Copy then "I have taken it to WhatsApp"
    HandedOff --> Confirmed: Admin records that it was sent
    Confirmed --> [*]
```

1. The admin picks a date, type and categories. Empty categories are left out.
2. The server builds the text from **confirmed** records, applying R5 so nobody appears under both leave and movement.
3. The admin edits and previews it with WhatsApp bold and italic shown.
4. Share uses the phone's share sheet. If unavailable, `wa.me` opens. Copy is always available.
5. The admin chooses the JTMK group and presses send in WhatsApp.
6. Back in the app, the admin can mark it "Disahkan dihantar".

Example output with invented names and the default from Q6:

```text
*SENARAI PENUH KETIDAKHADIRAN & PERGERAKAN STAF JTMK*

🌴 *CUTI* 🌴

• STAF CONTOH A [01/12/2026 - 04/12/2026]
• STAF CONTOH B [04/12/2026]

📚 *KURSUS / LATIHAN* 📚

• STAF CONTOH C [03/12/2026 - 05/12/2026]

- PKS JTMK -
```

- With the generic heading, all leave types are merged. Showing "CUTI REHAT" beside a lone "CUTI" would reveal who is sick.
- The text contains names, categories and dates only. It has no access to `details` or `private_remarks`.
- If records change after the text is generated, the app warns and offers to regenerate. It does not overwrite edits.
- The app cannot know whether a message was delivered, and never says it was.
- Future official WhatsApp integration would be another class behind the `MessagingChannel` interface.

---

## 14. Hosting and deployment

**Recommended setup:** one Linux VPS with 2 vCPU, 4 GB RAM and 60 GB or more SSD, running Docker Compose. This suits fewer than 100 users. **Caddy** is the simplest HTTPS option because it obtains and renews certificates automatically.

### Costs

Indicative prices from web searches on 4 December 2026, mostly third-party listings. **Confirm on the provider's site before buying.** Malaysian listings may exclude 8% service tax.

| Item                     | Free or institutional option                                                                                       | Paid option                                                                                                                                                                                                                                                                                           |
| ------------------------ | ------------------------------------------------------------------------------------------------------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Server                   | PSIS server or virtual machine                                                                                     | About RM60 ([Exabytes](https://www.exabytes.my/servers/nvme-vps), "as low as" price) to RM136 ([WebServer.com.my](https://www.whtop.com/plans/webserver.com.my/133182)) per month. DigitalOcean is about [US$24](https://infratally.com/articles/digitalocean-droplet-pricing-guide-2026/) per month. |
| Domain                   | Subdomain from PSIS                                                                                                | .edu.my or .gov.my listed at about [RM80–100](https://www.shinjiru.com.my/blog/launch-your-online-presence-with-a-my-domain-now-only-rm8/), if eligible                                                                                                                                               |
| HTTPS certificate        | Let's Encrypt through Caddy                                                                                        | None needed                                                                                                                                                                                                                                                                                           |
| Email (SMTP)             | PSIS mail server, or [Brevo free plan](https://help.brevo.com/hc/en-us/articles/208580669) with 300 emails per day | Not expected at this size                                                                                                                                                                                                                                                                             |
| Off-server backups       | PSIS storage                                                                                                       | S3-compatible storage; price depends on provider                                                                                                                                                                                                                                                      |
| Laragon (development PC) | Non-commercial use without a licence, with a reminder popup                                                        | If a licence is needed (Q1): non-commercial from US$10, commercial from US$49 per year, as [listed](https://laragon.org/pricing)                                                                                                                                                                      |
| Software packages        | All open source                                                                                                    | None                                                                                                                                                                                                                                                                                                  |

**Estimate with a Malaysian VPS:** about RM720 to RM1,632 per year for the server, plus tax, domain and backup storage. With PSIS infrastructure, it could be close to zero.

### Deploying an update

1. Take a backup.
2. Build the new images, tagged by version.
3. Run `php artisan migrate --force` in a one-off container.
4. Start the new containers, which cache configuration, routes, views and events.
5. Check the health endpoints. If they fail, return to the previous image tag.

Expect a brief interruption. Deploy outside office hours. Rolling back an image does not undo a migration, so migrations will be written to stay compatible with the previous version.

### Backups

- **Nightly:** database dump and uploaded files in one AES-256 encrypted archive, sent off the server.
- **Retention proposal:** 7 daily, 4 weekly and 12 monthly.
- **Monitoring:** email alert if a backup fails or is too old.
- **Restore:** documented step by step and **actually tested** into an empty Docker setup in Phase 8, then yearly.
- `APP_KEY` and the backup password are kept separately. Without them, encrypted fields and archives cannot be recovered.

---

## 15. Development roadmap

Each phase ends with passing tests, a short demonstration and your approval before the next begins.

| Phase                         | Delivers                                                                                                                             | Size | Done when                                                                                                                                               |
| ----------------------------- | ------------------------------------------------------------------------------------------------------------------------------------ | :--: | ------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **1. Foundation and UI**      | Laragon setup, Laravel, theme, layouts, login, role navigation, screens reading seeded data, first Docker files and automated checks |  L   | One command starts development; hot reload works; three demo roles see the right menus; registration is gone; production images build in GitHub Actions |
| **2. Users and roles**        | Full permissions, invitations, user management, audit log, settings                                                                  |  L   | Every role is tested against every action; the last Super Admin cannot be removed                                                                       |
| **3. Staff and attendance**   | Directory, manual entry, rules R1–R7, calendar, holidays                                                                             |  L   | Every rule has tests; cards always add up to total staff                                                                                                |
| **4. Excel**                  | Import wizard, history, rejected rows, templates, exports                                                                            |  L   | Your sample file imports correctly; re-importing creates no duplicates                                                                                  |
| **5. WhatsApp**               | Generator, templates, share, history                                                                                                 |  M   | Tested on a real Android phone and iPhone                                                                                                               |
| **6. Information Hub**        | Articles, documents, contacts, notices, events                                                                                       |  L   | Restricted files return 403 even with a direct link                                                                                                     |
| **7. Reports**                | Analytics, daily, monthly and annual reports, Excel and PDF                                                                          |  M   | Report totals match dashboard totals                                                                                                                    |
| **8. Testing and deployment** | Security review, PWA, performance, production images, guides                                                                         |  L   | Backup restored successfully into a fresh environment                                                                                                   |

**Adjustments to your phases**

- The core tables move from Phase 2 to Phase 1, so the dashboard shows calculated numbers from the start and not placeholder code that is thrown away.
- In Phase 1, module screens are **view-only**. Buttons appear when their function works, following your rule against non-functional buttons.
- Calendar events move to Phase 3 for public holidays. Phase 6 adds the other event types.
- The service worker starts in Phase 1 to settle the build-tool question early.

**Progress**

- 4 December 2026: Phase 1 built and tested on the development PC. The production images have not been built yet. GitHub Actions builds them after the first push.
- 4 December 2026: Phase 2 built and tested on the development PC, using the recommended defaults for Q11 (only Super Admin invites) and Q12 (2FA required for Super Admin and Admin). Added to the plan: resetting someone's 2FA, and linking an account to a staff record. Left for later: editing attendance categories (Phase 3), and the logo, branding, heading decorations and notification settings, which nothing uses yet.

### Technical limitations

| Limitation            | What it means                                                                                                |
| --------------------- | ------------------------------------------------------------------------------------------------------------ |
| WhatsApp groups       | A person must press send. The app cannot post to an ordinary group or confirm delivery.                      |
| iPhone installation   | No automatic install prompt. Users follow the in-app guide.                                                  |
| Testing on phones     | Installation and the share sheet need HTTPS, so phones need a test server or secure tunnel before Phase 5.   |
| Offline use           | Only an offline page. Staff data is deliberately not stored on the phone.                                    |
| Docker not on this PC | Docker faults appear in GitHub Actions or on the test server, not locally. Fixing them takes longer.         |
| One server            | If it fails, the app is down until it is restored. Nightly backups mean up to a day's entries could be lost. |
| PDF reports           | DomPDF suits tables and simple layouts, not complex charts.                                                  |
| Document search       | Searches titles, descriptions and tags, not text inside PDF or Word files.                                   |

### What happens after approval

1. **You** approve the setup of PHP 8.5 and Node 24 in Laragon, and check the Laragon licence (Q1). No WSL, Docker or restart is needed on this PC.
2. **I** confirm the PHP, Node and MySQL versions, then build Phase 1 only.
3. **You** review Phase 1 before Phase 2 begins.
