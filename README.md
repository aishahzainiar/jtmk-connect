# JTMK CONNECT

Staff management and information system for Jabatan Teknologi Maklumat dan Komunikasi (JTMK), Politeknik Sultan Idris Shah. Internal use only.

Laravel 13, React 19 with Inertia, Tailwind CSS 4 and MySQL 8.4. It runs with a few commands or Docker on a PC, and Docker Compose on a server.

- [Run it on your PC](docs/SETUP.md): what to do after cloning, with Docker or with commands
- [Deploy to a server](docs/DEPLOYMENT.md)
- [Planning report and roadmap](docs/planning/PLANNING_REPORT.md)

## Status

Phases 1 and 2 of 8 are complete: login with 2FA, roles, invitations, user management, system settings, the audit log, and screens for the other modules. Staff, notices, calendar, announcements and attendance can be added and changed; attendance records are listed after a Super Admin verifies them. Excel import, WhatsApp announcements and downloads arrive in later phases.

## Run with Docker

Run these in **Git Bash**, in the project folder, with Docker Desktop open. In PowerShell, write `.\jtmk` instead of `./jtmk.cmd`.

```bash
./jtmk.cmd docker dev
```

Open <http://localhost:8000>. Test emails are at <http://localhost:8025>. Logins are in [SETUP.md](docs/SETUP.md#demo-logins).

Changes to the code show without a rebuild:

| What changed                       | Run                                                              |
| ---------------------------------- | ---------------------------------------------------------------- |
| Design or text                     | Nothing, the browser updates by itself                           |
| Other PHP code                     | Nothing, press F5                                                |
| A new migration, or only `.env`    | `./jtmk.cmd docker dev`                                          |
| New code from GitHub, or a package | `git pull`, then `./jtmk.cmd docker dev --build`                 |
| Stop, and keep the data            | `./jtmk.cmd docker stop`                                         |
| See errors                         | `./jtmk.cmd docker logs --tail=100`                              |
| Create a Super Admin               | `./jtmk.cmd docker exec app php artisan jtmk:create-super-admin` |

`./jtmk.cmd docker`, without `dev`, builds the system as it runs on a server. Use it for a last check before updating the live site. It needs a rebuild after every change, and adds demo data when there are no staff. Both ways use the same database.

Plain `php artisan` does not work on the PC with Docker. Put `./jtmk.cmd docker exec app` in front of it. Never run `docker compose down -v`: it deletes the database.

## Run without Docker

It needs the tools in [SETUP.md](docs/SETUP.md#b-commands), option B.

```powershell
.\jtmk dev
```

```powershell
.\jtmk test
```

Run `.\jtmk` to see the rest.

## Update the live site (Hostinger)

The live site is on Hostinger web hosting, without Docker, so it does not follow [DEPLOYMENT.md](docs/DEPLOYMENT.md). Local changes and local data never reach it by themselves.

1. **On the PC, in Git Bash** (PowerShell damages the file). Build, check the result at <http://localhost:8000>, then pack it:

    ```bash
    git pull
    ./jtmk.cmd docker
    ```

    ```bash
    mkdir -p backups
    docker run --rm --entrypoint tar jtmk-connect-app czf - . > backups/jtmk-hostinger.tar.gz
    ```

2. **In hPanel**, export the database with phpMyAdmin. Then use File Manager to upload `backups/jtmk-hostinger.tar.gz` to the domain's folder, next to `public_html` and not inside it.

3. **In the Hostinger terminal** (the `>_` icon in File Manager):

    ```bash
    cd ~/domains/jtmkpsis.com/jtmk-connect
    php artisan down
    tar xzf ../jtmk-hostinger.tar.gz
    php artisan migrate --force
    php artisan optimize
    php artisan up
    rm ../jtmk-hostinger.tar.gz
    ```

    If a command fails, stop and fix it before `php artisan up`.

After editing `.env` on Hostinger, run `php artisan optimize` there. Never run `php artisan key:generate` again: it breaks everyone's two-factor login. Never commit `.env`.

## Deploy on Vercel

Vercel with a TiDB Cloud database is also possible: see [VERCEL.md](docs/VERCEL.md).
