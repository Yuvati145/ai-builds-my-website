#!/usr/bin/env bash
# One-time setup: adds the Laravel framework files around this repo's application code.
# Needs: PHP 8.2+, Composer, MySQL. On Windows run it in Git Bash.
set -euo pipefail

if [ -f artisan ]; then echo "Laravel is already installed here."; exit 0; fi

TMP="$(mktemp -d)"
composer create-project laravel/laravel "$TMP/skeleton" --no-interaction

# Copy the skeleton WITHOUT overwriting this repo's own files (routes, controllers, .env.example...)
cp -Rn "$TMP/skeleton/." .
rm -rf "$TMP"

composer require smalot/pdfparser --no-interaction

[ -f .env ] || cp .env.example .env
php artisan key:generate

cat <<'MSG'

Done. Next:
  1. Put your MySQL details and GEMINI_API_KEY in .env
  2. Create the database:   mysql -u root -p -e "CREATE DATABASE ai_builds_my_website CHARACTER SET utf8mb4"
  3. php artisan migrate
  4. php artisan storage:link
  5. Terminal A: php artisan serve
     Terminal B: php artisan queue:work --timeout=900
  6. Open http://localhost:8000
MSG
