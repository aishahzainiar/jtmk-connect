# Development setup (Windows with Laragon)

Do this once per PC. Afterwards, only [Every day](#every-day) matters.

## 1. Tools

Install [Laragon](https://laragon.org) in `C:\laragon`. Check its licence for your use: newer versions need a paid licence for commercial use.

Then add two tools. Existing versions can stay.

| Tool                                | Download                                            | Extract to                                    |
| ----------------------------------- | --------------------------------------------------- | --------------------------------------------- |
| PHP 8.5, "VS17 x64 Thread Safe" zip | [windows.php.net](https://windows.php.net/download) | `C:\laragon\bin\php\php-8.5.x-Win32-vs17-x64` |
| Node 24 LTS, Windows x64 zip        | [nodejs.org](https://nodejs.org/en/download)        | `C:\laragon\bin\nodejs\node-v24`              |

`php.exe` and `node.exe` must sit directly inside those folders.

In the PHP folder, copy `php.ini-development` to `php.ini`, then remove the `;` in front of these lines:

```ini
extension_dir = "ext"
extension=curl
extension=exif
extension=fileinfo
extension=gd
extension=intl
extension=mbstring
extension=openssl
extension=pdo_mysql
extension=zip
```

[Composer](https://getcomposer.org/download/) and [Git](https://git-scm.com/download/win) are also needed.

If Laragon is in another folder, set the Windows environment variable `LARAGON_ROOT` to it.

## 2. Databases

Open Laragon and press **Start All**, then **Database**. Run this SQL with a password of your own in both places marked `CHOOSE_A_PASSWORD`:

```sql
CREATE DATABASE jtmk_connect CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE jtmk_connect_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE USER 'jtmk'@'localhost' IDENTIFIED BY 'CHOOSE_A_PASSWORD';
CREATE USER 'jtmk'@'127.0.0.1' IDENTIFIED BY 'CHOOSE_A_PASSWORD';
GRANT ALL ON jtmk_connect.* TO 'jtmk'@'localhost', 'jtmk'@'127.0.0.1';
GRANT ALL ON jtmk_connect_test.* TO 'jtmk'@'localhost', 'jtmk'@'127.0.0.1';
```

Tests empty `jtmk_connect_test` every time they run. They never touch `jtmk_connect`.

## 3. Project

In the project folder:

```powershell
Copy-Item .env.example .env
```

Open `.env` and fill in `DB_PASSWORD`. Never commit this file. Then:

```powershell
.\jtmk setup
```

```powershell
.\jtmk seed
```

## Every day

1. Open Laragon and press **Start All**.
2. Run `.\jtmk dev` in the project folder.
3. Open <http://localhost:8000>.

Changes to the code appear in the browser by themselves. Press Ctrl+C to stop.

## Demo logins

The password for all of them is `DEMO_USER_PASSWORD` in `.env`. All names and records are invented.

| Email                  | Role                             |
| ---------------------- | -------------------------------- |
| `superadmin@jtmk.test` | Super Admin                      |
| `admin@jtmk.test`      | Admin                            |
| `staf@jtmk.test`       | Staff                            |
| `tidakaktif@jtmk.test` | Deactivated, so login is refused |

## Emails

Invitations and password reset emails go to Mailpit, which comes with Laragon. Turn it on in Laragon's settings under **Services & Ports**, then open <http://localhost:8025>. No real email is sent. If Mailpit is off, the application says that the email could not be sent, and an invitation is not saved.

## Two-factor login

Super Admins and Admins must use an authenticator app. On a development PC, `REQUIRE_TWO_FACTOR=false` in `.env` lets the demo logins skip this. Change it to `true` and restart `.\jtmk dev` to try it. Production ignores the setting and always requires it.

To remove it from a demo login you can no longer open:

```powershell
.\jtmk artisan jtmk:reset-two-factor superadmin@jtmk.test
```

## Testing the installable app

The service worker runs only with built files, not during `.\jtmk dev`. Stop `dev`, then:

```powershell
.\jtmk npm run build
```

```powershell
.\jtmk artisan serve
```

Phones need HTTPS to install the app, so that is tested on a server.

## Problems

| Message                             | What to do                                                                                   |
| ----------------------------------- | -------------------------------------------------------------------------------------------- |
| MySQL is not running                | Press **Start All** in Laragon.                                                              |
| PHP 8.5 or Node 24 was not found    | Check the folders in step 1.                                                                 |
| Access denied for user 'jtmk'       | `DB_PASSWORD` in `.env` differs from the one in step 2.                                      |
| The page is blank or has no styling | Run `.\jtmk dev`. If it is already running, stop it, delete `public\hot` and start it again. |
| Port 8000 is in use                 | Another copy is running. Close it first.                                                     |
