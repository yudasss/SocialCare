# Panduan Deployment Server Produksi (Production Deployment Guide)
**SocialCare — Enterprise Multi-Tenant Donation & Social Assistance Management Platform**

---

## 1. Kebutuhan Sistem & Spesifikasi Server (System Requirements)

- **Sistem Operasi:** Ubuntu 22.04 LTS / 24.04 LTS (atau Debian 12)
- **Web Server:** Nginx (disarankan) atau Apache 2.4 dengan `mod_rewrite`
- **PHP Version:** PHP 8.2 atau PHP 8.3 dengan ekstensi:
  - `php-fpm`, `php-mysql`, `php-mbstring`, `php-xml`, `php-curl`, `php-bcmath`, `php-zip`, `php-intl`, `php-gd`
- **Basis Data:** MySQL 8.0+ atau MariaDB 10.11+
- **Node.js & NPM:** Node.js v20 LTS / v22 LTS (untuk Vite asset bundling)
- **Composer:** Composer v2.7+
- **Proses Background:** Supervisor (Queue Worker) & System Cron

---

## 2. Instalasi Paket Server (Ubuntu/Debian)

Jalankan perintah berikut di server VPS/Cloud:

```bash
# Update repository sistem
sudo apt update && sudo apt upgrade -y

# Instal Nginx, Git, Curl, Unzip, Supervisor
sudo apt install -y nginx git curl unzip supervisor

# Tambahkan repository PHP Sury (jika belum tersedia)
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update

# Instal PHP 8.2 dan ekstensi yang dibutuhkan
sudo apt install -y php8.2 php8.2-fpm php8.2-mysql php8.2-mbstring \
    php8.2-xml php8.2-curl php8.2-bcmath php8.2-zip php8.2-intl php8.2-gd

# Instal Composer secara global
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Instal Node.js 20 LTS
curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash -
sudo apt install -y nodejs
```

---

## 3. Clone Repository & Konfigurasi Direktori

```bash
# Direktori webroot standar
cd /var/www
sudo git clone https://github.com/organization/socialcare.git socialcare
cd /var/www/socialcare

# Atur kepemilikan direktori ke www-data
sudo chown -R www-data:www-data /var/www/socialcare
sudo chmod -R 775 /var/www/socialcare/storage /var/www/socialcare/bootstrap/cache
```

---

## 4. Konfigurasi Environment Produksi (.env)

Salin template konfigurasi:
```bash
cp deploy/production.env.example .env
nano .env
```

Pastikan variabel-variabel kunci berikut terisi dengan benar:

```ini
APP_NAME="SocialCare"
APP_ENV=production
APP_KEY= # Dihasilkan via php artisan key:generate
APP_DEBUG=false
APP_URL=https://socialcare.org

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=socialcare_db
DB_USERNAME=socialcare_prod_user
DB_PASSWORD=GantiDenganPasswordKuatDanAman

SESSION_DRIVER=database
QUEUE_CONNECTION=database
CACHE_STORE=database

# ==========================================
# Payment Gateway Configuration
# ==========================================
# Pilihan: simulator, midtrans, xendit
PAYMENT_GATEWAY_DRIVER=midtrans
PAYMENT_GATEWAY_SIMULATOR_ENABLED=false

# Kredensial Midtrans Produksi
MIDTRANS_SERVER_KEY=Mid-server-xxxxxxxxxxxxxxxxxxxx
MIDTRANS_CLIENT_KEY=Mid-client-xxxxxxxxxxxxxxxxxxxx
MIDTRANS_MERCHANT_ID=Gxxxxxxxxx
MIDTRANS_IS_PRODUCTION=true

# URL Webhook Resmi untuk Dashboard Payment Gateway
# Set URL Callback di Dashboard Midtrans / Xendit ke:
# https://socialcare.org/api/v1/payments/webhook
```

---

## 5. Instalasi Dependensi & Optimalisasi Laravel

Jalankan perintah berikut di direktori `/var/www/socialcare`:

```bash
# 1. Generate Application Encryption Key
php artisan key:generate

# 2. Instal dependensi PHP produksi (tanpa dev package)
composer install --no-dev --optimize-autoloader

# 3. Jalankan migrasi basis data & seeder role permissions
php artisan migrate --force
php artisan db:seed --class=RolePermissionSeeder --force

# 4. Buat symlink storage publik
php artisan storage:link

# 5. Build aset frontend (Tailwind CSS v4 + Vite)
npm ci
npm run build

# 6. Kompilasi dan kunci cache produksi (Speed Optimization)
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

---

## 6. Konfigurasi Nginx & Sertifikat SSL (HTTPS)

1. Salin konfigurasi Nginx dari `deploy/nginx/socialcare.conf`:
   ```bash
   sudo cp deploy/nginx/socialcare.conf /etc/nginx/sites-available/socialcare.conf
   sudo ln -s /etc/nginx/sites-available/socialcare.conf /etc/nginx/sites-enabled/
   ```
2. Uji konfigurasi Nginx:
   ```bash
   sudo nginx -t
   sudo systemctl reload nginx
   ```
3. Pasang sertifikat SSL gratis via Let's Encrypt Certbot:
   ```bash
   sudo apt install -y certbot python3-certbot-nginx
   sudo certbot --nginx -d socialcare.org -d www.socialcare.org
   ```

---

## 7. Konfigurasi Background Queue Worker (Supervisor)

Untuk memastikan pengiriman email notifikasi, pemrosesan webhook, dan kwitansi donasi berjalan di latar belakang tanpa membebani respon HTTP:

1. Salin konfigurasi Supervisor:
   ```bash
   sudo cp deploy/supervisor/socialcare-worker.conf /etc/supervisor/conf.d/socialcare-worker.conf
   ```
2. Muat ulang Supervisor:
   ```bash
   sudo supervisorctl reread
   sudo supervisorctl update
   sudo supervisorctl start socialcare-worker:*
   ```
3. Periksa status worker:
   ```bash
   sudo supervisorctl status
   ```

---

## 8. Konfigurasi Task Scheduler (Crontab)

Tambahkan scheduler Laravel ke crontab pengguna `www-data`:
```bash
sudo crontab -u www-data -e
```
Tambahkan baris berikut:
```cron
* * * * * cd /var/www/socialcare && php artisan schedule:run >> /dev/null 2>&1
```
*Scheduler ini akan otomatis menjalankan pembersihan tagihan kedaluwarsa (`payments:check-expired`) setiap 15 menit.*

---

## 9. Skrip Deployment Otomatis (Zero-Downtime)

Untuk update kode di masa mendatang, cukup jalankan skrip deployment:
```bash
chmod +x deploy/deploy.sh
sudo ./deploy/deploy.sh
```

---

## 10. Verifikasi Kesiapan Server (Health Check)

Setelah deployment selesai, lakukan verifikasi:
1. **Health Check API:** Buka `https://socialcare.org/api/v1/health` &rarr; pastikan status `OK` dan database terhubung.
2. **Dokumentasi API:** Buka `https://socialcare.org/api/documentation`.
3. **Simulasi Checkout Donasi:** Buka `https://socialcare.org/programs` dan lakukan uji donasi melalui QRIS / Virtual Account.
4. **Log Sistem:** Periksa log dengan `tail -f storage/logs/laravel.log`.
