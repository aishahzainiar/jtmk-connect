# JTMK CONNECT

Staff management and information system for Jabatan Teknologi Maklumat dan Komunikasi (JTMK), Politeknik Sultan Idris Shah. Internal use only.

Laravel 13, React 19 with Inertia, Tailwind CSS 4 and MySQL 8.4. It runs with a few commands or Docker on a PC, and Docker Compose on a server.

- [Run it on your PC](docs/SETUP.md): what to do after cloning, with Docker or with commands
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

Or with Docker:

```powershell
.\jtmk docker
```

Run `.\jtmk` to see the rest.
