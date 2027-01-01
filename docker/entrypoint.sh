#!/bin/sh

role=${CONTAINER_ROLE:-none}
is_baked_prod=false
if [ -f /var/www/.baked-prod ]; then
    is_baked_prod=true
fi

if [ ! -f /var/www/.env ]; then
    if [ -f /var/www/.env.example ]; then
        cp /var/www/.env.example /var/www/.env
        echo ".env file not found, copied .env.example to .env"
    else
        echo "Error: .env and .env.example files not found. Please create an .env file." >&2
        exit 1
    fi
fi

# Extract environment information
is_production=false
if grep -q "^APP_ENV=production" .env; then
    is_production=true
fi

# Configure Git to trust the working directory (only relevant when .git is mounted)
if [ -d /var/www/.git ]; then
    git config --global --add safe.directory /var/www
fi

if [ "$role" = "scheduler" ]; then
    while true; do
        su -s /bin/sh -c "php /var/www/artisan schedule:run --verbose --no-interaction" www-data
        sleep 60
    done
elif [ "$role" = "queue" ]; then
    exec su -s /bin/sh -c "php /var/www/artisan queue:work --verbose --no-interaction" www-data
elif [ "$role" = "reverb" ]; then
    exec su -s /bin/sh -c "php /var/www/artisan reverb:start --host=${REVERB_SERVER_HOST:-0.0.0.0} --port=${REVERB_SERVER_PORT:-8090}" www-data
elif [ "$role" = "app" ]; then
    if [ "$is_baked_prod" = true ]; then
        echo "Baked production image detected. Syncing storage and public volumes..."

        # Seed missing storage directories inside the persistent named volume
        mkdir -p /var/www/storage/framework/cache/data \
            /var/www/storage/framework/sessions \
            /var/www/storage/framework/views \
            /var/www/storage/logs \
            /var/www/storage/rust-libs \
            /var/www/storage/app/public \
            /var/www/bootstrap/cache

        if [ -d /var/www/rust-libs-dist ]; then
            cp -f /var/www/rust-libs-dist/*.so /var/www/storage/rust-libs/
        fi

        # Sync baked public assets into the shared volume served by Nginx (replace build/ so old hashes don't linger)
        if [ -d /var/www/public-dist ]; then
            rm -rf /var/www/public/build
            cp -a /var/www/public-dist/. /var/www/public/
        fi
    else
        # Check APP_ENV and run appropriate composer install
        if [ "$is_production" = true ]; then
            echo "Production environment detected. Running composer install --no-dev..."
            composer install --no-dev --optimize-autoloader
        else
            echo "Development environment detected. Running composer install..."
            composer install
        fi

        # Compile rust modules
        chmod +x ./rust/compile.sh
        ./rust/compile.sh
    fi

    # Generate APP_KEY if not set or empty in the .env file (skip if .env is read-only)
    app_key=$(grep -E "^APP_KEY=" .env | cut -d '=' -f2 | tr -d '[:space:]' | tr -d '\r')
    if [ -z "$app_key" ]; then
        if [ -w .env ]; then
            echo "APP_KEY is empty or not set. Generating a new key..."
            php artisan key:generate --force
        else
            echo "Error: APP_KEY is empty and .env is read-only." >&2
            exit 1
        fi
    else
        echo "APP_KEY is set."
    fi

    # Ensure storage and bootstrap/cache directories have correct ownership for www-data
    chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache

    # Run migrations as www-data to ensure log files are created with correct ownership
    su -s /bin/sh -c "php artisan migrate --force" www-data

    # Only run caching in production (as www-data to ensure correct file ownership)
    if [ "$is_production" = true ]; then
        echo "Production environment: Caching configurations..."
        su -s /bin/sh -c "php artisan cache:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache" www-data
    fi

    exec php-fpm
else
    echo "Could not match the container role \"$role\""
    exit 1
fi
