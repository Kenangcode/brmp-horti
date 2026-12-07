# Panduan Instalasi - BRMP Hortikultura

Aplikasi ini dibangun dengan **Laravel 13** (PHP 8.3+) dan **MySQL 8**.

## 1. Kebutuhan Sistem

- PHP 8.3 atau lebih baru (ekstensi: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `zip`, `intl`)
- Composer 2
- MySQL 8 / MariaDB 10.6+ (misal lewat Laragon, XAMPP, atau Docker)
- Node.js 20+ (opsional, hanya jika ingin mengubah aset frontend)

## 2. Struktur Paket

```
brmp-hortikultura/
├── app/ bootstrap/ config/ database/ public/ resources/ routes/ storage/ tests/
├── public/build/            # aset frontend sudah dikompilasi
├── composer.json
├── database/brmp_hortikultura.sql   # struktur + isi database
└── PANDUAN-INSTALASI.md
```

## 3. Langkah Instalasi

1. Ekstrak folder project, lalu buka terminal di dalam folder tersebut.

2. Install dependency PHP:

   ```bash
   composer install
   ```

3. Salin file konfigurasi, lalu sesuaikan kredensial MySQL:

   ```bash
   copy .env.example .env      # Windows
   cp .env.example .env        # Linux/macOS
   php artisan key:generate
   ```

4. Import dump database. File `database/brmp_hortikultura.sql` sudah berisi perintah
   `CREATE DATABASE`, jadi database tidak perlu dibuat manual:

   ```bash
   mysql -u root -p < database/brmp_hortikultura.sql
   ```

   Atau lewat phpMyAdmin: tab **Import** → pilih file `.sql` → **Go**
   (pilih database `brmp_hortikultura` jika sudah ada).

   Jika file `.sql` tidak tersedia, buat database kosong `brmp_hortikultura`
   lalu jalankan migrasi + seeder:

   ```bash
   php artisan migrate --seed
   ```

5. Buat symbolic link storage (untuk file upload/gambar):

   ```bash
   php artisan storage:link
   ```

6. Jalankan aplikasi:

   ```bash
   php artisan serve
   ```

   Buka `http://localhost:8000`.

## 4. Akun Login

### Role pengguna

Sistem memiliki dua role:

| Role (`users.role`) | Label tampilan     | Hak akses |
| ------------------- | ------------------ | --------- |
| `admin`             | Admin              | Semua fitur operasional (dashboard, kontrol dosing pump, riwayat sensor, catatan & panen, export CSV) **dan** halaman **Kelola Web** (`/admin`) untuk mengelola akun Petugas Lapangan serta varietas tanaman. |
| `petugas_lapangan`  | Petugas Lapangan   | Sama seperti Admin untuk fitur operasional, kecuali halaman Kelola Web. |

Pada versi sebelumnya role bernama `manajemen` dan `tukang_kebun`. Migration
`2026_12_05_000000_migrate_user_roles_to_admin_and_petugas_lapangan` otomatis
memindahkan data lama (`manajemen` → `admin`, `tukang_kebun` → `petugas_lapangan`).
Jalankan `php artisan migrate` setelah menarik pembaruan ini.

Akun Petugas Lapangan baru dibuat oleh Admin melalui menu **Kelola Web → Kelola Pengguna**, dan
langsung aktif (email dianggap terverifikasi) sehingga bisa langsung login.

Akun mengikuti isi tabel `users` pada dump database:

| Email                         | Nama        |
| ----------------------------- | ----------- |
| `tes@gmail.com`               | tes         |
| `lala@gmail.com`              | lala        |
| `setya@gmail.com`             | setya       |
| `guy@brmp.co.id`              | asakujaku   |
| `muhammadaqilfazli@gmail.com` | aqil fazli  |
| `halo@gmail.com`              | haloo       |

Password tersimpan dalam bentuk hash (tidak bisa dibaca). Jika password tidak
diketahui, reset salah satu akun dengan perintah:

```bash
php artisan tinker --execute="\App\Models\User::where('email','guy@brmp.co.id')->update(['password'=>bcrypt('password')]);"
```

Akun tersebut kemudian bisa login dengan password `password`.

Jika memakai `php artisan migrate --seed` (tanpa dump), akun awal adalah
`test@example.com` / `password`.

## 5. Konfigurasi Database

Nilai default ada di `.env`:

| Variabel      | Nilai               |
| ------------- | ------------------- |
| `DB_CONNECTION` | `mysql`           |
| `DB_HOST`     | `127.0.0.1`         |
| `DB_PORT`     | `3306`              |
| `DB_DATABASE` | `brmp_hortikultura` |
| `DB_USERNAME` | `root`              |
| `DB_PASSWORD` | (kosong)            |

Sesuaikan `DB_USERNAME` / `DB_PASSWORD` dengan MySQL di komputer masing-masing.

## 6. Menjalankan untuk Uji Perangkat ESP32

1. Pastikan MySQL menyala dan database sudah diimpor.

2. Jalankan server agar bisa diakses dari jaringan (bukan hanya komputer sendiri):

   ```bash
   php artisan serve --host=0.0.0.0 --port=8000
   ```

   Alternatif: tambahkan `SERVER_HOST=0.0.0.0` di `.env`, lalu cukup `php artisan serve`.

3. Cari IP komputer: `ipconfig` (Windows) → **IPv4 Address**, misalnya `192.168.1.10`.

4. Alamat yang dipakai ESP32: `http://192.168.1.10:8000/api/sensor/store`
   (jangan memakai `localhost` / `127.0.0.1` dari ESP32).

5. Izinkan port 8000 di Windows Firewall (biasanya muncul pop-up saat pertama kali
   server dijalankan — pilih jaringan **Private**). Jika perlu, jalankan sebagai
   Administrator:

   ```powershell
   netsh advfirewall firewall add rule name="Laravel 8000" dir=in action=allow protocol=TCP localport=8000
   ```

6. ESP32 dan komputer harus berada di **jaringan yang sama** (Wi-Fi/hotspot yang sama).
   Wi-Fi kampus yang memakai *client isolation* tidak bisa dipakai; gunakan hotspot
   dari laptop/HP.

### Endpoint API

| Method | URL                      | API Key |
| ------ | ------------------------ | ------- |
| POST   | `/api/sensor/store`      | ya      |
| GET    | `/api/hydroponic/config` | ya      |
| POST   | `/api/dosing/log`        | ya      |
| GET    | `/api/cocopeat/config`   | ya      |
| GET    | `/api/sensor/latest`     | tidak   |

API key dikirim lewat header `X-API-KEY` (atau field form `api_key`), nilainya
mengikuti `IOT_API_KEY` di `.env` (default `brmp_horti_super_secret_key_2026`).

### Uji tanpa ESP32

Request dengan API key yang salah akan dibalas `401`. Contoh dari PowerShell:

```powershell
# Data cocopeat
curl.exe -X POST http://127.0.0.1:8000/api/sensor/store `
  -H "X-API-KEY: brmp_horti_super_secret_key_2026" `
  -H "Accept: application/json" `
  -H "Content-Type: application/json" `
  -d '{"type":"cocopeat","suhu_tanah":28.5,"kelembapan_tanah":65,"ph_tanah":6.7,"pompa_aktif":false}'

# Data hidroponik
curl.exe -X POST http://127.0.0.1:8000/api/sensor/store `
  -H "X-API-KEY: brmp_horti_super_secret_key_2026" `
  -H "Accept: application/json" `
  -H "Content-Type: application/json" `
  -d '{"type":"hidroponik","tds_ppm":800,"suhu_air":26.2}'

# Cek data terbaru
curl.exe http://127.0.0.1:8000/api/sensor/latest
```

### Catatan performa

`php artisan serve` di Windows hanya melayani satu request sekaligus. Dashboard
melakukan polling tiap 5 detik, jadi saat diuji bersamaan dengan ESP32 bisa terasa
lambat. Untuk pengujian yang lebih stabil, gunakan Apache/Nginx Laragon
(misalnya `http://brmp-horti.test`).

## 7. Catatan

- Folder `vendor/`, `node_modules/`, dan `.env` tidak disertakan karena bersifat lokal.
- Aset frontend sudah tersedia di `public/build`, jadi `npm install` & `npm run build` tidak wajib.
- Jika ingin mengubah tampilan/JS: `npm install` lalu `npm run build`.
- Endpoint API untuk perangkat ESP32 ada di `routes/api.php`.
