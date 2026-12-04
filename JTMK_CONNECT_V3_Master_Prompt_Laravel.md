# MASTER PROJECT DEVELOPMENT PROMPT

# JTMK CONNECT V3.0 (Laravel Edition)

## Staff Management & Department Information Hub

You are an expert senior full-stack software architect, Laravel engineer, UI/UX designer, database architect and security engineer.

Your task is to design and develop a complete, production-ready, mobile-first Progressive Web Application (PWA) named:

**JTMK CONNECT**

Tagline:
"One Department. One Platform. Connected Information."

This application is exclusively developed for:

Jabatan Teknologi Maklumat dan Komunikasi (JTMK), Politeknik Sultan Idris Shah (PSIS), Selangor, Malaysia.

IMPORTANT PROJECT SCOPE:

This is an INTERNAL DEPARTMENT MANAGEMENT AND INFORMATION SYSTEM for JTMK PSIS only.

Do not build this as a POLYCC-wide system, multi-institution system, SaaS platform or multi-department platform. Do not add multi-tenancy.

The primary purpose is to centralise departmental administration, staff attendance, staff movements, WhatsApp announcements, departmental documents and important information.

The primary administrator is the department secretary.

The application will be accessed by a selected group of administrators and normal staff users (estimated under 100 users).

==================================================

1. TECHNOLOGY STACK
   \==================================================

Architecture: a single Laravel monolith using Inertia.js with a React frontend. There is no separate API project and no separate SPA deployment. Laravel handles routing, authentication, authorisation, validation and data. React renders the pages.

Backend:

- PHP 8.3 or newer.
- Laravel (latest stable major version).
- MySQL 8 (or MariaDB 10.6+) as the database. Keep the code database-agnostic so PostgreSQL could be used instead.
- Laravel authentication from the official Laravel React starter kit (session-based, cookie authentication, CSRF protection).
- spatie/laravel-permission for roles and permissions.
- maatwebsite/excel (Laravel Excel) for Excel import, export and templates.
- barryvdh/laravel-dompdf for PDF reports.
- spatie/laravel-activitylog for audit logging (or a custom audit_logs table if justified).
- spatie/laravel-backup for scheduled database and file backups.
- Laravel queues (database driver) for long-running imports and exports.
- Laravel Scheduler for scheduled tasks (archiving expired notices, backups).
- Laravel private storage disk for documents, served only through authorised routes or temporary signed URLs.
- Pest for automated tests.

Frontend:

- React with TypeScript.
- Inertia.js (React adapter).
- Vite (Laravel Vite plugin).
- Tailwind CSS.
- shadcn/ui components (included with the official Laravel React starter kit) where useful.
- Lucide React icons.
- Ziggy for using Laravel named routes in React.
- Recharts for charts and analytics.
- date-fns for date handling and formatting.
- SheetJS (xlsx) only if client-side preview of spreadsheets is needed before upload. Server-side processing with Laravel Excel is the source of truth.
- vite-plugin-pwa for the web app manifest and service worker.

Validation:

- Laravel Form Request classes are the authoritative validation layer for every write action.
- Use Inertia's useForm helper for forms. Display server validation errors inline.
- Client-side validation is a convenience only and must never replace server validation.

Containerisation:

- Docker and Docker Compose for BOTH local development and production.
- See Section 2A for the full Docker requirements.

Do not introduce additional technologies or paid services without explaining why they are required.

==================================================
2A. DOCKER ENVIRONMENT
==================================================

The entire application must run in Docker. The developer should only need Docker Desktop (Windows/macOS) or Docker Engine (Linux) installed. PHP, Composer, Node.js and MySQL must NOT be required on the host machine.

Use a custom Docker setup (not Laravel Sail) so the same images and structure work in development and production.

Required services (Docker Compose):

1. app – PHP 8.3 FPM with required extensions (pdo_mysql, mbstring, intl, gd, zip, bcmath, exif, opcache). Includes Composer.
2. web – Nginx serving the Laravel public folder and proxying PHP requests to app.
3. db – MySQL 8 with a named volume for persistent data.
4. queue – same image as app, running php artisan queue:work.
5. scheduler – same image as app, running php artisan schedule:work.
6. node – Node.js LTS for the Vite dev server (development only).
7. mailpit – local email catcher for testing invitations and password resets (development only).

File structure:

- docker/ folder containing Dockerfile(s), Nginx config and PHP ini files.
- compose.yaml – base services.
- compose.override.yaml – development settings (source code bind mount, Vite dev server, Mailpit, exposed DB port for local tools).
- compose.prod.yaml – production settings.
- .dockerignore.

Development requirements:

- Bind mount the source code so changes appear immediately.
- Vite hot reload must work from inside the container (configure Vite host and HMR settings).
- Run all Artisan, Composer, npm and test commands through docker compose exec (for example docker compose exec app php artisan migrate).
- Provide a Makefile or short scripts for common commands (up, down, shell, migrate, seed, test, logs). Ensure the commands also work on Windows (document PowerShell equivalents if make is unavailable).
- Handle file permission issues on bind mounts (run PHP as a non-root user matching the host UID where needed).

Production requirements:

- Multi-stage Dockerfile: install Composer dependencies without dev packages, build frontend assets with npm run build, then copy only what is needed into a slim final image.
- No source code bind mounts; code is baked into the image.
- Run containers as a non-root user.
- Enable OPcache.
- Run php artisan config:cache, route:cache, view:cache and event:cache on deploy.
- Secrets come from environment variables or an .env file on the server. Never bake secrets or .env into the image.
- Do not expose the MySQL port publicly.
- Named volumes for MySQL data and Laravel storage (uploaded documents) so data survives container rebuilds.
- Health checks for app, web and db.
- restart: unless-stopped for all production services.
- HTTPS via a reverse proxy (for example Caddy or Nginx with Let's Encrypt). Propose the simplest option during planning.
- Log to stdout/stderr so docker compose logs works.

Backups:

- Back up the MySQL volume (database dump) and the storage volume (uploaded documents) on a schedule, stored outside the server.
- Document how to restore both into a fresh Docker setup.

Safety:

- Never run docker compose down -v, docker volume rm, docker system prune --volumes or any command that deletes volumes on an environment containing real data without explicit approval.

================================================== 2. EXISTING WORKSPACE AND EXISTING DATA
==================================================

Before writing code:

1. Inspect the current development workspace and any existing project files.
2. Report whether the workspace is empty or contains an existing project.
3. If an existing Laravel project exists, inspect composer.json, package.json, .env.example, config files, migrations, models and routes, and propose how to reuse them.
4. Never commit or print real secrets from .env files.

The department previously had an existing Supabase project. It is NOT the backend for this application. However:

- Do not delete, reset or modify the existing Supabase project.
- Ask whether it contains existing data (for example staff lists or attendance records) that should be migrated.
- If migration is required, propose a read-only export (CSV/SQL export from Supabase) and a Laravel import command or seeder. Present the mapping and wait for approval before importing.
- Do not store Supabase keys in this application.

================================================== 3. BRAND IDENTITY AND DESIGN SYSTEM
==================================================

Application name:
JTMK CONNECT

Design direction:

- Modern.
- Professional.
- Premium.
- Futuristic but suitable for an educational government institution.
- Clean and intuitive.
- Administrative dashboard experience.

Colour palette (define as Tailwind theme tokens):

Primary Navy: #102A43
Secondary Teal: #0D9488
Background: #F8FAFC
Surface: #FFFFFF
Text: #1E293B
Success: Green
Warning: Amber
Danger: Red

Typography:
Inter or Plus Jakarta Sans, self-hosted (do not depend on external font CDNs at runtime).

UI requirements:

MOBILE:

- Bottom navigation.
- Mobile-friendly cards.
- Easy-to-use forms.
- Touch-friendly buttons (minimum 44px touch targets).
- Clear status indicators.
- Responsive lists.
- Compact dashboard.
- Simple navigation.

DESKTOP:

- Sidebar navigation.
- Top navigation bar.
- Dashboard widgets.
- Responsive tables.
- Administrative workspace.

Language:

- Primary language: Bahasa Melayu.
- Secondary language: English where appropriate.
- Store all interface text in translation files (Laravel lang files shared to React), not hardcoded in components.

Create a consistent design system and shared component library across all modules.

================================================== 4. USER ROLES AND ACCESS CONTROL
==================================================

Implement three roles using spatie/laravel-permission. Use granular permissions (for example attendance.create, attendance.update, documents.upload, users.manage-admins) assigned to roles, so access can be adjusted without code changes.

A. SUPER ADMIN

The Super Admin is the owner of JTMK CONNECT.

Permissions:

- Full system access.
- Appoint multiple administrators.
- Promote Staff to Admin.
- Change user roles.
- Activate and deactivate user accounts.
- Manage all modules.
- Manage system settings.
- Manage staff records.
- Manage documents and announcements.
- View all reports.
- View audit logs.
- Configure application settings.

Only Super Admin can appoint or remove Admin privileges.

The system must always have at least one active Super Admin. Prevent the last Super Admin from being demoted or deactivated.

The first Super Admin is created through a secure Artisan command (for example php artisan jtmk:create-super-admin), never through a public page.

B. ADMIN

Multiple Admin accounts are supported.

Admin permissions:

- Manage staff information.
- Import Excel files.
- Add attendance records.
- Edit attendance records.
- Manage leave records.
- Manage staff movements.
- Generate WhatsApp announcements.
- Manage announcement templates.
- Publish departmental notices.
- Upload documents.
- Manage information hub content.
- Generate reports.

C. STAFF / NORMAL USER

Staff permissions:

- View authorised attendance dashboard.
- View published announcements.
- Search staff directory.
- View authorised staff contact information.
- Read departmental information.
- Access approved documents.
- View departmental calendar.
- Download authorised forms and documents.

Restrictions:

- Cannot edit attendance records.
- Cannot import Excel.
- Cannot delete administrative records.
- Cannot manage other users.
- Cannot change system settings.
- Cannot access restricted administrative information.

IMPORTANT:
Permissions must be enforced on the server using middleware, Policies and Gates on every route and controller action, not merely hidden in the frontend.

Never send restricted data to the browser through Inertia page props, even if the UI does not display it. Use API Resources or explicit field selection to control exactly which fields each role receives.

Public self-registration must be disabled. Users join only by invitation from an authorised administrator.

================================================== 5. MAIN APPLICATION NAVIGATION
==================================================

Create the following main navigation menus:

1. Dashboard
2. Staff Directory
3. Attendance & Movement
4. Smart Announcement
5. Information Hub
6. Notice Board
7. Department Calendar
8. Reports & Analytics
9. User Management
10. System Settings

For normal staff users, display only menus that their role is authorised to access.

Use mobile bottom navigation for the most frequently used functions (suggested: Dashboard, Attendance, Announcement, Info Hub, More) and a More menu for other modules.

================================================== 6. MODULE 1 – DASHBOARD
==================================================

Create a professional interactive dashboard.

Display:

- Total registered staff.
- Staff present at office.
- Staff on annual leave.
- Staff on medical leave.
- Staff attending courses.
- Staff attending meetings.
- Staff on official duty.
- Staff working outside the office.
- Staff with pending or unconfirmed status.

Dashboard components:

A. Attendance Summary Cards
Use different visual indicators for each attendance category.

B. Today's Staff Movement
Display:

- Staff name.
- Position.
- Attendance category.
- Date.
- Duration.
- Relevant remarks where authorised.

C. Attendance Analytics
Include:

- Daily attendance statistics.
- Monthly attendance trends.
- Leave statistics.
- Staff movement statistics.

D. Quick Actions

- Import Excel.
- Add Attendance.
- Generate WhatsApp Announcement.
- Add Notice.
- Upload Document.

E. Latest Department Information
Display:

- Latest announcements.
- Upcoming events.
- Important reminders.
- Recently uploaded documents.

Allow date, month and category filtering.

All dashboard statistics must be calculated from actual database records. Do not hardcode production statistics.

"Present at office" is calculated as active staff who have no confirmed absence or movement record covering the selected date, unless an explicit "Hadir di Pejabat" record exists.

For normal staff users, hide sensitive information and display only authorised information. Medical leave may be shown to staff only as a generic "Cuti" label if the Super Admin enables this in settings.

================================================== 7. MODULE 2 – STAFF DIRECTORY
==================================================

Create a searchable staff directory.

Staff fields:

- Staff ID.
- Full name.
- Designation.
- Position.
- Unit.
- Email.
- Official contact number.
- Employment status.
- Profile photograph (optional).

Features:

- Add staff.
- Edit staff.
- Archive staff (soft delete; never hard delete by default).
- Search staff.
- Filter by unit.
- Filter by designation.
- Import staff from Excel.
- Export staff to Excel.
- View staff profile.

A staff record may exist without a login account. A user account may be linked to one staff record.

Do not expose personal or sensitive contact information to unauthorised users.

================================================== 8. MODULE 3 – ATTENDANCE AND STAFF MOVEMENT
==================================================

This is one of the core modules.

Create a centralised daily attendance and movement management system.

Use a single attendance_records table with a category and a date range for leave, movements and attendance, instead of separate leave and movement tables. This avoids duplicated logic.

Attendance categories (stored in an attendance_categories table so they can be managed in System Settings):

1. Hadir di Pejabat.
2. Cuti Rehat.
3. Cuti Sakit.
4. Cuti Kecemasan.
5. Kursus / Latihan.
6. Mesyuarat.
7. Urusan Rasmi.
8. Bertugas di Luar.
9. Lain-lain.

Each category has: name, short code, colour, icon, display order, "is_sensitive" flag (true for Cuti Sakit), "is_exclusive" flag and "include_in_whatsapp" flag.

Features:

- Add attendance manually.
- Edit attendance records.
- Record start date and end date.
- Optional start time and end time for partial-day movements (for example a meeting in the morning).
- Record relevant remarks.
- Search staff.
- Filter by category.
- View daily attendance.
- View monthly calendar.
- Maintain historical records.
- Detect duplicate records.
- Detect overlapping records.
- Calculate staff status automatically for any selected date.

Proposed overlap rules (confirm during planning):

- Leave categories (Cuti Rehat, Cuti Sakit, Cuti Kecemasan) are exclusive. A staff member cannot have two confirmed exclusive records covering the same date.
- Partial-day categories (Mesyuarat, Urusan Rasmi) may coexist on the same date only if their time ranges do not overlap.
- A leave record overrides any movement record on the same date for dashboard counting.
- Conflicting records are saved with status "Pending verification" and flagged for an authorised administrator to resolve. They are never silently overwritten.

A staff member must never be counted in multiple mutually exclusive categories for the same date.

Record status:

- Confirmed.
- Pending verification.
- Cancelled.

The dashboard must distinguish confirmed records from unverified records.

================================================== 9. MODULE 4 – EXCEL IMPORT AND MANUAL ENTRY
==================================================

The system must support TWO methods of data entry. Both must use the same validation rules (shared Laravel validation logic or service classes) and the same database tables.

A. EXCEL IMPORT

Create a user-friendly Excel import wizard.

Workflow:

1. Upload Excel file.
2. Read spreadsheet on the server (Laravel Excel).
3. Preview spreadsheet contents.
4. Map Excel columns to system fields.
5. Validate staff names (match against the staff directory; suggest close matches for misspelled names).
6. Validate dates (accept DD/MM/YYYY and Excel date serials).
7. Validate attendance categories (allow mapping of variant spellings).
8. Detect duplicate records.
9. Identify invalid records.
10. Show import summary (valid, duplicate, conflicting, invalid).
11. Ask admin for confirmation.
12. Save valid records inside a database transaction.

Requirements:

- Support XLSX and XLS (and CSV).
- Maximum file size configurable (default 5 MB).
- Provide downloadable Excel templates.
- Allow flexible column mapping, and remember the last mapping used.
- Display validation errors per row.
- Support partial import of valid rows.
- Allow updating existing records only with explicit confirmation.
- Process large files using queued jobs with progress feedback.
- Maintain import history (import_batches and import_rows tables).
- Export rejected rows to Excel with error reasons.
- Never automatically delete existing records.

B. MANUAL ENTRY

Provide forms for:

- Add staff.
- Add attendance.
- Add leave.
- Add staff movement.
- Edit records.

================================================== 10. MODULE 5 – SMART WHATSAPP ANNOUNCEMENT
==================================================

This is a critical feature for the department secretary.

The system must automatically generate formatted WhatsApp announcements based on attendance and movement records.

A. DAILY ATTENDANCE ANNOUNCEMENT

Retrieve relevant confirmed records from the database.

Group records into:

- Cuti Rehat.
- Cuti Sakit.
- Cuti Kecemasan.
- Kursus / Latihan.
- Mesyuarat.
- Urusan Rasmi.
- Bertugas di Luar.

Generate messages using the following format:

SENARAI PENUH KETIDAKHADIRAN & PERGERAKAN STAF JTMK

[: ]CUTI REHAT[: ]

• NAMA STAF [TARIKH MULA - TARIKH AKHIR]

[: ]CUTI SAKIT[: ]

• NAMA STAF [TARIKH]

[: ]KURSUS / LATIHAN[: ]

• NAMA STAF [TARIKH]

[: ]URUSAN RASMI[: ]

• NAMA STAF [TARIKH]

- PKS JTMK -

This is only a formatting example. The "[: ]" markers represent heading decorations (possibly emojis). The heading decoration for each category must be configurable in settings.

The actual message must use real database records.

Support WhatsApp text formatting (_bold_, _italic_) in headings where configured.

Never include medical diagnoses, MC documents or private remarks in announcements. Only staff names, categories and dates.

B. ANNOUNCEMENT CUSTOMISATION

Allow admin to:

- Select announcement date.
- Select announcement type.
- Select categories.
- Include or exclude categories.
- Exclude empty categories automatically.
- Edit announcement heading.
- Edit generated message.
- Preview before sharing.
- Copy message.
- Share to WhatsApp.

Date format: DD/MM/YYYY.

Maintain appropriate line breaks and message formatting.

C. WHATSAPP SHARE

The department currently uses existing WhatsApp groups.

Implement sharing as follows:

1. Generate announcement.
2. Preview message.
3. Edit if necessary.
4. Press Share.
5. On mobile, use the Web Share API (navigator.share) so the admin can choose WhatsApp. If unavailable, open https://wa.me/?text=<URL-encoded message>.
6. Provide a Copy button as a fallback.
7. Admin selects the existing JTMK WhatsApp group.
8. Admin manually confirms and sends.

Do not use unofficial WhatsApp Web automation.

Do not claim successful delivery if the message was only copied or WhatsApp was opened.

Maintain announcement history with statuses:

- Draft.
- Prepared.
- Shared / handed off.
- Confirmed by admin (manually recorded).

Design a modular integration layer (for example a MessagingChannel interface) so an official WhatsApp Business integration can be evaluated in the future.

Do not assume the official WhatsApp Cloud API can automatically send to existing ordinary WhatsApp groups.

================================================== 11. MODULE 6 – CUSTOM ANNOUNCEMENT TEMPLATES
==================================================

Allow administrators to create custom templates stored in the database.

Default templates (seeded):

1. Daily Attendance.
2. Meeting Announcement.
3. Department Programme.
4. Important Notice.
5. Reminder.
6. General Information.
7. Official Instruction.
8. Custom Announcement.

Features:

- Create templates.
- Edit templates.
- Archive templates.
- Custom headings.
- Custom message body.
- Dynamic variables.
- Preview.
- Reuse saved templates.

Dynamic variables:

{{date}}
{{staff_name}}
{{start_date}}
{{end_date}}
{{meeting_time}}
{{meeting_venue}}
{{announcement_title}}

Use a safe, simple placeholder replacement. Do not evaluate templates as Blade or PHP code.

Do not require source code changes to add new announcement templates.

================================================== 12. MODULE 7 – JTMK INFORMATION HUB
==================================================

Create a centralised departmental knowledge repository.

The purpose is to allow staff to find important departmental information from one application.

Categories:

A. Department Information

- Department profile.
- Background.
- Vision and mission.
- Organisation chart.
- Unit structure.

B. Staff Information

- Staff directory.
- Designations.
- Official contacts.
- Unit assignments.

C. Administrative Information

- Department SOP.
- Administrative guidelines.
- Important procedures.
- Meeting procedures.

D. Academic Information

- Academic calendar.
- Teaching and learning references.
- Course information.
- Academic guidelines.

E. Documents and Forms

- Official forms.
- PDF documents.
- Word documents.
- Excel templates.
- Administrative references.

F. Important Contacts

- Department contacts.
- Important telephone numbers.
- Internal extensions.
- Relevant external contacts.

Features:

- Search information.
- Search document titles.
- Filter categories.
- Upload documents.
- Download documents.
- Add descriptions.
- Add tags.
- Mark important documents.
- Pin frequently accessed information.
- Archive outdated information.
- Document visibility levels: All Staff, Admin Only, Super Admin Only.

File storage:

- Store files on Laravel's private disk (not the public folder).
- Serve downloads through a controller that checks the user's permission, or through temporary signed URLs.
- Validate file type and size. Allow only approved types (PDF, DOCX, XLSX, PPTX, JPG, PNG).
- Store files with generated names; keep the original filename in the database.

================================================== 13. MODULE 8 – NOTICE BOARD
==================================================

Create a departmental digital notice board.

Administrators can publish:

- Department notices.
- Meeting information.
- Activity notices.
- Important reminders.
- Official instructions.
- Programme announcements.
- Department updates.

Each notice must contain:

- Title.
- Description.
- Category.
- Publication date.
- Expiry date.
- Priority.
- Attachment (optional).
- Author.
- Publication status (Draft, Published, Archived).

Features:

- Pin important notices.
- Search notices.
- Filter categories.
- Automatically archive expired notices (Laravel Scheduler).
- Display latest notices on dashboard.

Normal staff can only view published notices they are authorised to access.

================================================== 14. MODULE 9 – DEPARTMENT CALENDAR
==================================================

Create an integrated departmental calendar.

Display:

- Staff leave.
- Staff movements.
- Department meetings.
- Department programmes.
- Important deadlines.
- Academic activities.
- Important dates.

Views:

- Monthly.
- Weekly.
- Daily.

Features:

- Category filtering.
- Event details.
- Upcoming events.
- Calendar search.

Protect private staff information. Medical leave appears to normal staff only as generic leave, or is hidden, according to settings.

================================================== 15. MODULE 10 – REPORTS AND ANALYTICS
==================================================

Generate:

- Daily attendance reports.
- Monthly attendance reports.
- Annual attendance summaries.
- Leave statistics.
- Staff movement reports.
- Department activity reports.
- Announcement history.

Features:

- Date filtering.
- Month filtering.
- Category filtering.
- Staff filtering.
- Excel export (Laravel Excel).
- PDF export (DomPDF) with JTMK branding and print-friendly layout.

Reports must use actual database records.

Use queued jobs for large exports.

================================================== 16. MODULE 11 – USER MANAGEMENT
==================================================

Create a User Management module.

Features:

- View users.
- Invite users by email (signed invitation link with expiry; the user sets their own password).
- Assign roles.
- Promote Staff to Admin.
- Deactivate accounts (deactivated users are logged out and cannot sign in).
- Reactivate accounts.
- Manage access.
- View user activity.
- Reset password via email link.

Only Super Admin can manage Admin privileges.

All important changes must be recorded in audit logs.

Optional (propose in planning): two-factor authentication for Super Admin and Admin accounts.

================================================== 17. MODULE 12 – SYSTEM SETTINGS AND AUDIT LOG
==================================================

System settings (stored in the database, cached):

- Department name.
- Department logo.
- Default announcement footer (default: "- PKS JTMK -").
- Announcement heading decorations.
- Announcement templates.
- Attendance categories.
- Application branding.
- Language preferences.
- Notification settings.
- Medical leave visibility for normal staff.

Audit logs must record:

- User.
- Action.
- Affected record.
- Timestamp.
- IP address.
- Previous value where appropriate.
- Updated value where appropriate.

Audit logs are append-only. They cannot be edited or deleted through the application.

Restrict audit log access to authorised administrators.

================================================== 18. DATABASE DESIGN
==================================================

Prepare a relational database design for JTMK CONNECT using Laravel migrations.

Proposed tables:

1. users (login accounts; linked to staff)
2. staff (directory records)
3. units
4. attendance_categories
5. attendance_records (attendance, leave and movements)
6. announcements
7. announcement_templates
8. info_articles (Information Hub content)
9. info_categories
10. documents
11. notices
12. calendar_events
13. import_batches
14. import_rows
15. settings
16. invitations
17. Spatie permission tables (roles, permissions, model_has_roles, etc.)
18. activity_log (Spatie activity log) or audit_logs
19. Laravel default tables (sessions, jobs, failed_jobs, cache, password_reset_tokens)

These are proposed tables. Refine them during planning.

Define:

- Primary keys.
- Foreign keys.
- Relationships.
- Indexes (especially staff_id, category_id, start_date, end_date, status).
- Unique constraints.
- Timestamps.
- Soft deletes where records should be archived, not deleted.
- Validation rules.

Separate login accounts (users) from staff directory records (staff).

Passwords are stored only as Laravel's hashed passwords in the users table. Never store plain-text passwords.

Avoid unnecessary duplication of staff information.

Create a complete ERD (Mermaid diagram).

Maintain all schema changes as Laravel migration files. Never edit a migration that has already run in production; create a new migration instead.

Provide seeders for roles, permissions, attendance categories, default templates and settings. Provide separate factories and demo seeders for development data only.

================================================== 19. SECURITY AND PRIVACY
==================================================

Implement:

- Laravel session authentication with secure, HTTP-only cookies.
- CSRF protection.
- Role-based access control (spatie/laravel-permission).
- Policies and Gates for every model.
- Authorised file downloads from private storage.
- Protected administrative routes.
- Server-side validation (Form Requests) for all input.
- Rate limiting on login, invitation and password reset routes.
- Login throttling and account deactivation.
- Audit logging.
- Mass-assignment protection on all models.
- Security headers (Content Security Policy, HSTS in production).
- HTTPS only in production.
- APP_DEBUG=false in production.
- Appropriate error handling (no stack traces shown to users).
- Scheduled encrypted backups of the database and uploaded files, stored off the server.

Sensitive information:

Medical leave records, MC documents and personal staff information must be restricted to authorised administrators.

Normal staff users must not see medical diagnoses or private medical documents.

Do not publish sensitive medical information through the general dashboard or WhatsApp announcement.

Handle personal data in line with Malaysia's Personal Data Protection Act 2010 (PDPA) and institutional policy.

Apply the principle of least privilege.

================================================== 20. PWA AND MOBILE EXPERIENCE
==================================================

Make the application installable as a PWA using vite-plugin-pwa.

Requirements:

- Android support (install prompt).
- iPhone Home Screen support (apple-touch-icon and meta tags).
- A simple in-app guide explaining how to install on iPhone (Safari > Share > Add to Home Screen).
- Responsive desktop interface.
- Application icon set (192px, 512px, maskable).
- Splash screen.
- Mobile navigation.
- Fast loading.
- Appropriate offline fallback page.
- Connectivity indicators.

The service worker may cache static assets (JS, CSS, fonts, icons) only.

Do not cache authenticated pages, Inertia responses, API data or documents containing staff information.

Do not claim database updates succeeded when the device is offline. Disable submit actions while offline and show a clear message.

================================================== 21. DEPLOYMENT
==================================================

Target hosting: a Linux VPS with Docker Engine and Docker Compose installed (shared cPanel hosting is not suitable for Docker). The scheduler and queue worker run as their own containers, so no host cron or Supervisor is needed.

Prepare:

- .env.example with every variable documented.
- Local setup guide for a beginner (install Docker Desktop, clone, copy .env, docker compose up, run migrations and seeders, open the app in the browser).
- Deployment guide (VPS requirements, installing Docker, first-time setup, deploying updates by rebuilding images, running migrations inside the container, creating the first Super Admin).
- Backup and restore procedure for Docker volumes.
- Mail configuration for invitations and password resets (SMTP).

Explain any cost involved (hosting, domain, SMTP) before recommending it.

================================================== 22. DEVELOPMENT PHASES
==================================================

Develop the system progressively.

PHASE 1 – FOUNDATION AND UI/UX

- Workspace inspection.
- Docker development environment (all services from Section 2A) working end to end.
- Laravel project setup with the official React starter kit (Inertia + React + TypeScript + Tailwind), created inside the Docker environment.
- Disable public registration.
- Application branding and design tokens.
- Layouts (mobile bottom navigation, desktop sidebar).
- Login screen.
- Role-based navigation.
- Dashboard and all main module screens using development seed data.
- Responsive mobile design.

PHASE 2 – DATABASE, AUTHENTICATION AND ROLES

- Database ERD.
- Migrations and seeders.
- Roles and permissions.
- Policies.
- Super Admin creation command.
- User invitations.
- User management.
- Audit logging.

PHASE 3 – STAFF AND ATTENDANCE

- Staff directory.
- Attendance, leave and movements.
- Overlap and duplicate detection.
- Calendar.
- Manual entry.

PHASE 4 – EXCEL IMPORT AND EXPORT

- Excel upload.
- Column mapping.
- Validation.
- Duplicate detection.
- Queued import.
- Import history.
- Rejected rows export.
- Excel export and templates.

PHASE 5 – WHATSAPP ANNOUNCEMENT

- Announcement generator.
- Custom templates.
- Preview.
- Message editing.
- Copy function.
- WhatsApp Share.
- Announcement history.

PHASE 6 – INFORMATION HUB

- Department information.
- Document repository with private storage.
- Search.
- Notice board.
- Department calendar events.

PHASE 7 – REPORTING

- Dashboard analytics.
- Daily, monthly and annual reports.
- Excel export.
- PDF export.

PHASE 8 – TESTING AND DEPLOYMENT

- Pest feature tests for every permission rule (each role must be tested against every protected action).
- Functional testing.
- Mobile testing (Android Chrome, iPhone Safari).
- Security testing.
- Database testing.
- PWA testing.
- Performance optimisation (eager loading, indexes, caching).
- Production Docker image build and test (compose.prod.yaml).
- Deployment documentation.
- Backup and restore test.

================================================== 23. DEVELOPMENT RULES
==================================================

1. Build modular and reusable components.
2. Maintain a clean project structure (Controllers thin; business logic in Service or Action classes).
3. Use TypeScript for all frontend code.
4. Do not hardcode production data.
5. The Laravel database is the single source of truth.
6. All dashboard statistics must be dynamically calculated.
7. Do not create fake success notifications.
8. Do not leave non-functional buttons.
9. Implement loading, empty and error states.
10. Validate all forms on the server.
11. Confirm destructive actions.
12. Maintain all schema changes as migrations.
13. Document environment variables.
14. Write and run tests for each module before proceeding.
15. Use demo data only in development seeders.
16. Never overwrite existing records without explicit confirmation.
17. Never run migrate:fresh, migrate:reset, db:wipe or destructive SQL against any database containing real data.
18. Never commit secrets or .env files.
19. Use database transactions for multi-step writes.
20. Keep the system exclusively for JTMK PSIS.
21. Run all PHP, Composer, Artisan, npm and test commands inside Docker containers, not on the host machine.
22. Never delete Docker volumes containing real data without explicit approval.

================================================== 24. FIRST TASK – SYSTEM ANALYSIS AND PLANNING
==================================================

IMPORTANT:

DO NOT START CODING THE ENTIRE APPLICATION IMMEDIATELY.

First, inspect the existing workspace and analyse the requirements.

Prepare these deliverables:

1. Existing workspace audit.
2. Existing data sources (including whether data must be migrated from the old Supabase project).
3. Proposed system architecture (Laravel + Inertia + React), including a Docker services diagram.
4. Complete database ERD.
5. User role and permission matrix (roles × permissions table).
6. Mobile and desktop navigation structure.
7. UI/UX wireframes for all modules.
8. Proposed folder structure.
9. Migration and seeder plan.
10. Authorisation and security strategy (Policies, permissions, private files).
11. Attendance overlap rules (final proposal).
12. Excel import workflow.
13. WhatsApp announcement workflow.
14. Hosting and deployment plan, including costs.
15. Development roadmap.

Clearly identify:

- Existing components that can be reused.
- New components required.
- Packages to be installed and why.
- Potential conflicts.
- Security considerations.
- Technical limitations.
- Questions that need my answer before development.

Present the complete planning report first.

WAIT FOR MY APPROVAL BEFORE IMPLEMENTING PHASE 1.

The final objective is to deliver a reliable, secure, professional and fully functional mobile application for JTMK PSIS.

This must be a real departmental management and information system, not merely a static dashboard or UI prototype.
