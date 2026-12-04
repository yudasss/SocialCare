#!/bin/bash
# ==============================================================================
# Automated Production Deployment Script for SocialCare
# Usage: ./deploy/deploy.sh
# ==============================================================================

set -e

echo "🚀 Starting SocialCare Deployment..."

APP_DIR="/var/www/socialcare"
cd "$APP_DIR"

# 1. Enable Maintenance Mode with 60 seconds retry header
echo "⏳ Activating maintenance mode..."
php artisan down --retry=60 || true

# 2. Pull latest release from repository
echo "📥 Pulling latest codebase from git..."
git pull origin main

# 3. Install composer dependencies (optimized for production)
echo "📦 Installing PHP dependencies..."
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

# 4. Run database migrations safely
echo "🗄️ Running database migrations..."
php artisan migrate --force

# 5. Clear and rebuild production caches
echo "⚡ Optimizing Laravel caches..."
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# 6. Build and bundle frontend assets
echo "🎨 Building frontend assets (Vite + Tailwind)..."
if command -v npm &> /dev/null; then
    npm ci
    npm run build
fi

# 7. Ensure storage symlink exists
php artisan storage:link || true

# 8. Set proper permissions
echo "🔒 Securing directory permissions..."
chown -R www-data:www-data "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"
chmod -R 775 "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"

# 9. Restart background queue workers
echo "🔄 Restarting queue workers..."
php artisan queue:restart
if command -v supervisorctl &> /dev/null; then
    supervisorctl reread
    supervisorctl update
    supervisorctl restart socialcare-worker:* socialcare-reverb || supervisorctl restart all
fi

# 10. Disable Maintenance Mode
echo "✅ Bringing application back online..."
php artisan up

echo "🎉 SocialCare deployment completed successfully!"

