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

Vercel tidak memakai `git pull` manual. Push ke GitHub akan otomatis memicu deploy.

Namun aplikasi Laravel + MySQL + perangkat ESP32 biasanya lebih cocok di VPS, cPanel, atau hosting Laravel. Vercel serverless bukan host standar untuk koneksi MySQL lokal dan polling ESP32 di jaringan lokal.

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
