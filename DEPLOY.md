# Panduan Deploy BRMP Hortikultura

## 1. Penting soal database

Deploy normal **tidak mereset database**.

```bash
php artisan migrate --force
```

Perintah di atas hanya menjalankan migration baru. Data lama tetap aman.

Jangan jalankan perintah ini di production kecuali memang ingin menghapus semua data:

```bash
php artisan migrate:fresh
php artisan migrate:fresh --seed
php artisan db:wipe
```

## 2. Membuat akun admin

Registrasi publik sudah ditutup. Akun dibuat oleh Admin melalui menu **Kelola Web**, atau dari server:

```bash
php artisan admin:create
```

Atau tanpa interaktif:

```bash
php artisan admin:create --name="Administrator" --email="admin@domain.com"
```

Kata sandi akan diminta secara tersembunyi.

Alternatif lewat `.env`:

```env
ADMIN_NAME=Administrator
ADMIN_EMAIL=admin@domain.com
ADMIN_PASSWORD=passwordkuat
```

Lalu:

```bash
php artisan db:seed --class=AdminUserSeeder --force
```

Seeder tidak memakai password default. Jika `ADMIN_PASSWORD` kosong, akun admin tidak dibuat.

## 3. Hubungkan project ke GitHub

Di komputer lokal, dari folder project:

```bash
git init
git add .
git commit -m "Initial commit"
git branch -M main
git remote add origin https://github.com/USERNAME/NAMA-REPO.git
git push -u origin main
```

Buat repository kosong dulu di GitHub. Jangan centang opsi membuat README karena project sudah punya file sendiri.

File `.env` tidak ikut terkirim ke GitHub karena sudah masuk `.gitignore`.

## 4. Update web dari GitHub

Jika server memakai Git dan project sudah di-clone:

Di lokal:

```bash
git add .
git commit -m "Update fitur"
git push
```

Di server:

```bash
git pull origin main
composer install --no-dev --optimize-autoloader
php artisan migrate --force
npm ci
npm run build
php artisan optimize:clear
```

Jika `public/build` tidak ikut di-commit, `npm run build` wajib dijalankan di server.

## 5. Jika memakai Vercel

Vercel tidak memakai `git pull` manual. Push ke GitHub akan otomatis memicu deploy setelah repo terhubung.

### Syarat wajib

1. Login Connection GitHub ditambahkan di Vercel:
   - Buka `https://vercel.com/account/login-connections`
   - Hubungkan akun GitHub yang memiliki repo
2. Database MySQL harus bisa diakses dari internet. MySQL cPanel biasanya menolak koneksi dari IP Vercel. Gunakan MySQL cloud seperti Railway, Aiven, atau TiDB Cloud.
3. Storage upload harus memakai object storage (S3/R2) karena filesystem container Vercel tidak permanen.

### Konfigurasi container

Project ini sudah memiliki `Dockerfile` dan `.dockerignore`.

Set framework project Vercel ke container:

```bash
vercel project update --framework container --yes
```

Lalu deploy:

```bash
vercel --prod
```

### Environment variables Vercel

Isi minimal:

```env
APP_NAME="BRMP Hortikultura"
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:...
APP_URL=https://domain-anda.com

DB_CONNECTION=mysql
DB_HOST=host-database
DB_PORT=3306
DB_DATABASE=nama_database
DB_USERNAME=user_database
DB_PASSWORD=password_database

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
LOG_CHANNEL=stderr

IOT_API_KEY=kunci-rahasia-iot
```

Jika provider MySQL mewajibkan sertifikat SSL:

```env
MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt
```

### Migration ke database cloud

Jalankan dari komputer lokal dengan `.env` sementara yang mengarah ke database cloud:

```bash
php artisan migrate --force
php artisan admin:create
```

Jangan menjalankan `migrate:fresh` di database yang sudah berisi data.

### Catatan penting

Aplikasi Laravel + MySQL + ESP32 tetap lebih stabil di VPS atau cPanel yang mendukung PHP. Vercel cocok untuk web server container, tetapi database dan storage tetap harus eksternal.

## 6. Checklist production

```bash
cp .env.example .env
php artisan key:generate
php artisan migrate --force
php artisan storage:link
php artisan admin:create
npm ci
npm run build
php artisan optimize:clear
```

Pastikan `.env` production memakai:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.com
```

Jangan bagikan `APP_KEY`, password database, atau `IOT_API_KEY` ke publik.
