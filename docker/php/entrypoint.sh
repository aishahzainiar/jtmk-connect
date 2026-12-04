#!/bin/sh
set -e

# Configuration comes from the server's environment, so it can only be cached when the container starts.
php artisan optimize --quiet

exec "$@"
