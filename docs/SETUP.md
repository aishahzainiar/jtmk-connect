# Run it on your PC (Windows)

First get the code. You need [Git](https://git-scm.com/download/win) and access to the repository.

```powershell
git clone https://github.com/aishahzainiar/jtmk-connect.git
```

```powershell
cd jtmk-connect
```

Then choose **one** way:

|                         | A. Docker                                              | B. Commands                   |
| ----------------------- | ------------------------------------------------------ | ----------------------------- |
| Best for                | Trying the system                                      | Changing the code             |
| Install first           | Docker Desktop                                         | PHP, Node, Composer and MySQL |
| After changing the code | The browser updates by itself with `.\jtmk docker dev` | The browser updates by itself |
| Memory                  | 8 GB at least, 16 GB is comfortable                    | Works on 8 GB                 |

Both use <http://localhost:8000>, so run only one at a time. Each has its own database.

## A. Docker

1. Install [Docker Desktop](https://docs.docker.com/desktop/setup/install/windows-install/), open it and wait until it says it is running. It may ask to install WSL 2 and restart the PC. Check its [licence](https://docs.docker.com/subscription/desktop-license/): education use is free, but larger companies and government bodies need a paid plan.

2. In the project folder:

    ```powershell
    .\jtmk docker
    ```

    The first time takes several minutes. It creates `.env` with random passwords, builds the images, creates the tables, adds demo data and starts everything.

3. Open <http://localhost:8000> and use a [demo login](#demo-logins).

To stop. The data stays:

```powershell
.\jtmk docker stop
```

To start again, or after `git pull`, run `.\jtmk docker`. To see what is running, or the messages when something is wrong:

```powershell
.\jtmk docker ps
```

```powershell
.\jtmk docker logs --tail=100
```

To change the code, start it with `.\jtmk docker dev` instead. Changes then show without a rebuild. Add `--build` after a package changed.

Do not add `down -v`: it deletes the database. To put the system on a server, follow [DEPLOYMENT.md](DEPLOYMENT.md) instead.

## B. Commands

Steps 1 to 3 are needed once per PC. Afterwards, only [Every day](#every-day) matters.

### 1. Tools

| Tool                                | Download                                                        |
| ----------------------------------- | --------------------------------------------------------------- |
| PHP 8.5, "VS17 x64 Thread Safe" zip | [windows.php.net](https://windows.php.net/download)             |
| Node 24                             | [nodejs.org](https://nodejs.org/en/download)                    |
| Composer                            | [getcomposer.org](https://getcomposer.org/download/)            |
| MySQL 8.4                           | [dev.mysql.com](https://dev.mysql.com/downloads/mysql/8.4.html) |

Extract PHP to a folder such as `C:\tools\php-8.5`, with `php.exe` directly inside. In that folder, copy `php.ini-development` to `php.ini`, then remove the `;` in front of these lines:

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

The MySQL installer asks for a root password. Keep it for step 2, and let it run MySQL as a Windows service, so that it starts with the PC.

Tell the project where PHP is by creating a file named `jtmk.local.ps1` in the project folder. Git ignores it.

```powershell
$php = 'C:\tools\php-8.5'
```

The file can also have these lines. Add them only if you need them:

```powershell
# If "node -v" does not show v24: the folder with node.exe.
$node = 'C:\tools\node-v24'

# If MySQL is not a Windows service: the folder with bin\mysqld.exe and my.ini. ".\jtmk dev" then starts it.
$mysql = 'C:\tools\mysql-8.4'
```

### 2. Databases

Open **MySQL 8.4 Command Line Client** from the Start menu and enter the root password. Run this with a password of your own in both places marked `CHOOSE_A_PASSWORD`:

```sql
CREATE DATABASE jtmk_connect CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE jtmk_connect_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE USER 'jtmk'@'localhost' IDENTIFIED BY 'CHOOSE_A_PASSWORD';
CREATE USER 'jtmk'@'127.0.0.1' IDENTIFIED BY 'CHOOSE_A_PASSWORD';
GRANT ALL ON jtmk_connect.* TO 'jtmk'@'localhost', 'jtmk'@'127.0.0.1';
GRANT ALL ON jtmk_connect_test.* TO 'jtmk'@'localhost', 'jtmk'@'127.0.0.1';
```

Tests empty `jtmk_connect_test` every time they run. They never touch `jtmk_connect`.

### 3. Project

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

### Every day

1. Run `.\jtmk dev` in the project folder.
2. Open <http://localhost:8000>.

Changes to the code appear in the browser by themselves. Press Ctrl+C to stop. If `.\jtmk dev` started MySQL, it keeps running in its own minimised window: press Ctrl+C there to stop it.

After `git pull`, run `.\jtmk setup` again. It installs new packages and creates new tables, and keeps your data.

## Demo logins

The password for all of them is `DEMO_USER_PASSWORD` in `.env`. All names and records are invented.

| Email                  | Role                             |
| ---------------------- | -------------------------------- |
| `superadmin@jtmk.test` | Super Admin                      |
| `admin@jtmk.test`      | Admin                            |
| `staf@jtmk.test`       | Staff                            |
| `tidakaktif@jtmk.test` | Deactivated, so login is refused |

## Emails

No real email is sent. Invitations and password reset emails go to Mailpit, a test inbox at <http://localhost:8025>.

- **Docker:** it is already running.
- **Commands:** download [Mailpit](https://github.com/axllent/mailpit/releases) and run `mailpit.exe` when you need it. If it is off, the application says that the email could not be sent, and an invitation is not saved.

## Two-factor login

Super Admins and Admins must use an authenticator app. On a development PC, `REQUIRE_TWO_FACTOR=false` in `.env` lets the demo logins skip this. Change it to `true` and restart to try it. Production ignores the setting and always requires it.

To remove it from a demo login you can no longer open:

```powershell
.\jtmk artisan jtmk:reset-two-factor superadmin@jtmk.test
```

With Docker:

```powershell
.\jtmk docker exec app php artisan jtmk:reset-two-factor superadmin@jtmk.test
```

## Testing the installable app

The service worker runs only with built files. Docker always uses them. With commands, stop `.\jtmk dev`, then:

```powershell
.\jtmk npm run build
```

```powershell
.\jtmk artisan serve
```

Phones need HTTPS to install the app, so that is tested on a server.

## Problems

| Message                             | What to do                                                                                                                    |
| ----------------------------------- | ----------------------------------------------------------------------------------------------------------------------------- |
| PHP 8.5 or Node 24 is needed        | Another version was found first. Set the right folder in `jtmk.local.ps1`.                                                    |
| MySQL is not running                | Open **Services** in Windows and start MySQL, or set `$mysql` in `jtmk.local.ps1`.                                            |
| MySQL did not start                 | Read the reason in its window. Another MySQL may already be using the data.                                                   |
| Access denied for user 'jtmk'       | Commands: `DB_PASSWORD` in `.env` differs from step 2. Docker: it was changed after the first start, so put the old one back. |
| The page is blank or has no styling | Run `.\jtmk dev`. If it is already running, stop it, delete `public\hot` and start it again.                                  |
| Port 8000 is in use                 | Another copy is running. Stop `.\jtmk dev` or run `.\jtmk docker stop`.                                                       |
| Docker was not found                | Open Docker Desktop, then open a new terminal.                                                                                |
| Cannot connect to the Docker daemon | Docker Desktop is not running yet. Open it and wait.                                                                          |
