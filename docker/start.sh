#!/bin/sh

echo "=== Town Tech backend starting ==="

if [ ! -f ".env" ]; then
    cp .env.example .env
fi

if [ ! -f "vendor/autoload.php" ]; then
    composer install --no-interaction --optimize-autoloader --no-security-blocking
fi

if ! grep -Eq '^APP_KEY=base64:.+' .env 2>/dev/null; then
    php artisan key:generate --force 2>/dev/null || true
fi

if [ ! -L "public/storage" ]; then
    php artisan storage:link --force 2>/dev/null || true
fi

echo "[1] Waiting for database..."
for i in $(seq 1 40); do
    if php -r 'try { new PDO("mysql:host=".getenv("DB_HOST").";port=".(getenv("DB_PORT") ?: 3306).";dbname=".getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); exit(0); } catch (Exception $e) { exit(1); }' 2>/dev/null; then
        echo "  Database is ready."
        break
    fi
    echo "  Waiting for MySQL... ($i/40)"
    sleep 2
done

echo "[2] Running migrations..."
php artisan migrate --force

echo "[3] Seeding an empty database..."
USER_COUNT=$(php artisan tinker --execute='echo App\Models\User::count();' 2>/dev/null | tail -n 1 | tr -dc '0-9')
if [ -z "$USER_COUNT" ] || [ "$USER_COUNT" = "0" ]; then
    php artisan db:seed --force 2>/dev/null || true
else
    echo "  Database already seeded (users: $USER_COUNT). Skipping seed."
fi

echo "[4] Starting Laravel server..."
php artisan serve --host=0.0.0.0 --port=8000
