# Deployment

> **Not ready for real use yet.** Automatic off-server backups arrive in Phase 8. Use this guide for a test server with invented data until then.

## What runs on the server

| Container            | Job                                                                          |
| -------------------- | ---------------------------------------------------------------------------- |
| `caddy`              | HTTPS, with automatic certificates. The only container open to the internet. |
| `web`                | Nginx: static files, passes the rest to `app`                                |
| `app`                | PHP 8.5 and Laravel                                                          |
| `queue`, `scheduler` | Background and timed work, from the same image as `app`                      |
| `db`                 | MySQL 8.4, reachable only by the other containers                            |

Staff data lives in the Docker volumes `database` and `storage`. **Never run `docker compose down -v`, `docker volume rm` or `docker system prune --volumes` on the server.** They delete that data.

## First deployment

You need a Linux server with 4 GB RAM, [Docker Engine](https://docs.docker.com/engine/install/) with the Compose plugin, a domain name pointing to the server, ports 80 and 443 open, and an SMTP mail account.

1. Clone the repository on the server and enter the folder.

2. Create the settings file:

    ```bash
    cp .env.production.example .env
    chmod 600 .env
    ```

3. Create the secrets. Run the first command once for `APP_KEY`, and the second twice, for `DB_PASSWORD` and `DB_ROOT_PASSWORD`:

    ```bash
    echo "base64:$(openssl rand -base64 32)"
    openssl rand -hex 24
    ```

    Put them in `.env` with `APP_DOMAIN` and the `MAIL_` values. Keep a copy of `APP_KEY` in a password manager: without it, 2FA secrets cannot be read after a restore.

4. Make Docker Compose use both files in this folder:

    ```bash
    export COMPOSE_FILE=compose.yaml:compose.prod.yaml
    ```

5. Build, create the tables and add the reference data:

    ```bash
    docker compose build
    docker compose up -d --wait db
    docker compose run --rm app php artisan migrate --force
    docker compose run --rm app php artisan db:seed --force
    docker compose up -d --wait
    ```

6. Create the first Super Admin. The password is typed at a hidden prompt and needs 12 characters with upper and lower case letters, numbers and symbols:

    ```bash
    docker compose exec app php artisan jtmk:create-super-admin
    ```

7. Open `https://your-domain/login`, log in and set up two-factor login. Keep the recovery codes in a password manager. Then invite a second Super Admin under **Pengurusan Pengguna**, so one lost phone does not lock everyone out.

## Locked out

If a Super Admin lost both their phone and their recovery codes, another Super Admin can reset their 2FA under **Pengurusan Pengguna**. If there is no other one:

```bash
docker compose exec app php artisan jtmk:reset-two-factor person@example.com
```

## Updates

```bash
bash scripts/deploy.sh
```

It pulls the code, builds the images, saves the database to `backups/`, runs new migrations and restarts the containers. Copy the backup to another machine, because a backup on the same server is lost with the server.

## Checking problems

```bash
docker compose ps
docker compose logs --tail=100 app web caddy
```

## Restoring a database backup

This replaces the current data, so save the current database first. Full backup and restore instructions for data and documents arrive in Phase 8.

```bash
gunzip -c backups/FILE.sql.gz | docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysql -uroot "$MYSQL_DATABASE"'
```
