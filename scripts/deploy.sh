#!/usr/bin/env bash
# Updates the server to the latest version of the current branch. Run from the project folder.
set -euo pipefail

compose() { docker compose -f compose.yaml -f compose.prod.yaml "$@"; }

[[ -f .env ]] || { echo "There is no .env file. Follow docs/DEPLOYMENT.md first." >&2; exit 1; }

git pull --ff-only
compose build
compose up -d --wait db

mkdir -p backups
chmod 700 backups
backup="backups/before-deploy-$(date +%Y%m%d-%H%M%S).sql.gz"
compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysqldump -uroot --single-transaction --no-tablespaces "$MYSQL_DATABASE"' | gzip > "$backup"
echo "Database saved to $backup"

compose run --rm app php artisan migrate --force
compose up -d --wait --remove-orphans

echo "Update finished. Check the site, then copy the backup to another machine."
