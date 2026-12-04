#!/usr/bin/env bash
# ==============================================================================
# SocialCare Production Automated Deployment Script
# ==============================================================================

set -e

echo "🚀 [1/8] Starting SocialCare Production Deployment..."

# 1. Activate Maintenance Mode with Retry Allowance
echo "🔒 [2/8] Enabling maintenance mode..."
php artisan down --render="errors::503" --retry=60 || true

# 2. Pull Latest Changes from Main Branch
echo "📥 [3/8] Pulling latest production code from Git..."
git pull origin main

# 3. Install & Optimize Composer Dependencies
echo "📦 [4/8] Installing production composer dependencies..."
composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

# 4. Run Database Migrations Safely
echo "🗄️ [5/8] Running database migrations..."
php artisan migrate --force

# 5. Clear and Cache Application State (Config, Routes, Views, Events)
echo "⚡ [6/8] Caching configuration, routes, and views..."
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# 6. Ensure Storage Link & Permissions
echo "📂 [7/8] Ensuring storage symlinks & permissions..."
php artisan storage:link || true
chmod -R 775 storage bootstrap/cache

# 7. Restart Background Queue Workers
echo "🔄 [8/8] Restarting queue workers..."
php artisan queue:restart

# 8. Deactivate Maintenance Mode
php artisan up

echo "✅ SocialCare Production Deployment Completed Successfully!"

