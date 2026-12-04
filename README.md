# JTMK CONNECT

Staff management and information system for Jabatan Teknologi Maklumat dan Komunikasi (JTMK), Politeknik Sultan Idris Shah. Internal use only.

Laravel 13, React 19 with Inertia, Tailwind CSS 4 and MySQL 8.4. It runs on Laragon for development and Docker Compose in production.

- [Set up a development PC](docs/SETUP.md)
- [Deploy to a server](docs/DEPLOYMENT.md)
- [Planning report and roadmap](docs/planning/PLANNING_REPORT.md)

## Status

Phases 1 and 2 of 8 are complete: login with 2FA, roles, invitations, user management, system settings, the audit log, and view-only screens for the other modules. Entry forms for staff and attendance, Excel import, WhatsApp announcements and downloads arrive in later phases.

## Daily commands

```powershell
.\jtmk dev
```

```powershell
.\jtmk test
```

Run `.\jtmk` to see the rest.
