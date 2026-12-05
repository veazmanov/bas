#!/bin/bash
# Run on the server (ssh hetzner) to deploy the latest main.
set -e

cd /var/www/ibid.vjbe.net

git pull origin main

# The copyrighted transcriptions come from a separate private repository.
git -C resources/readings/texts pull origin main

composer install --no-dev --optimize-autoloader

# Create the SQLite DB if it doesn't exist yet (idempotent)
touch database/database.sqlite

# Storage dirs sometimes missing from fresh checkouts (empty dirs, only .gitignore tracked)
mkdir -p storage/framework/{sessions,views,cache/data} storage/logs bootstrap/cache

php artisan migrate --force

php artisan config:cache
php artisan route:cache
php artisan view:cache

# The web server (www-data) needs to write storage, the cache and the database.
# Files the web server created are already its own, so skip errors on those.
chgrp -R www-data storage bootstrap/cache database 2>/dev/null || true
chmod -R g+w storage bootstrap/cache database 2>/dev/null || true
