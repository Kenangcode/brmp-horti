# Diagram Alur Sistem Admin BRMP Hortikultura

Folder ini berisi diagram untuk laporan makalah kolokium. Diagram dibuat berdasarkan alur yang benar-benar diterapkan pada aplikasi Laravel di repositori ini.

## Berkas

| Berkas | Keterangan |
|---|---|
| `alur-sistem-admin.mmd` | Sumber Mermaid untuk diagram alur sistem admin |
| `alur-sistem-admin.svg` | Diagram vektor, cocok untuk Word 2016+ atau Illustrator |
| `alur-sistem-admin.png` | Diagram raster resolusi 2x, paling aman untuk disisipkan ke Word |
| `alur-data-esp32.mmd` | Sumber Mermaid untuk sequence diagram pertukaran data |
| `alur-data-esp32.svg` | Versi vektor diagram data |
| `alur-data-esp32.png` | Versi raster diagram data |
| `render.cjs` | Skrip untuk merender ulang seluruh diagram |

## Isi Diagram 1: Alur Sistem Admin

Alur yang digambarkan:

1. Admin membuka aplikasi dan login menggunakan email serta kata sandi.
2. Kredensial divalidasi. Jika gagal, sistem menampilkan pesan kesalahan dan admin diminta mengulang.
3. Setelah berhasil, admin masuk ke Dashboard Pemantauan yang menampilkan TDS, suhu air, status pompa, grafik, dan log dosing.
4. Dari dashboard, admin memilih menu:
   - **Kontrol Irigasi**: mengatur mode otomatis (pop up memilih varietas tanaman yang dikelola admin — beserta setpoint, histeresis, durasi dosing, dan jadwal dosing AB Mix: interval menit/jam atau jam tertentu) atau mode manual (pompa A/B/AB dengan durasi 1-10 detik). Pada mode otomatis, dosing manual dan parameter closed-loop dikunci; keduanya baru dapat diakses pada mode manual. Panel menampilkan status **Alat Sedang Jalan / Alat Berhenti**: pop up otomatis hanya muncul saat alat berhenti, tombol **Hentikan Alat** harus ditekan untuk memunculkannya kembali, dan saat alat berjalan tombol Otomatis hanya melanjutkan mode tanpa pop up. Panel **Media Cocopeat** kini aktif penuh dengan alur yang sama: pop up jadwal & threshold saat memilih Otomatis, status **Alat Sedang Jalan / Alat Berhenti**, tombol **Hentikan Alat**, serta Otomatis yang melanjutkan tanpa pop up selama alat berjalan. Jadwal dosing/penyiraman hidroponik dan cocopeat dapat diubah kapan saja, termasuk saat alat sedang berjalan, tanpa perlu menghentikan alat. Jadwal interval juga mendukung **rentang jam** (mis. 08:00 sampai 17:00) dengan interval tertentu di dalam rentang tersebut.
   - **Riwayat Sensor**: memfilter jenis lahan, melihat tabel riwayat, dan mengunduh CSV (tersedia untuk role admin maupun petugas lapangan).
   - **Catatan & Panen**: menambah catatan aktivitas, data morfologi tanaman hidroponik, serta tanggal tanam dan tanggal panen untuk pendataan panen.
   - **Kelola Web** (admin): mengelola akun pengguna dan menambah/mengubah varietas tanaman beserta preset nutrisi dan gambar varietasnya; varietas baru otomatis muncul pada pop up Mode Otomatis di Kontrol Irigasi.
   - **Profil Pengguna**: memperbarui nama/email dan kata sandi.
   - **Logout**: keluar dari sistem.
5. Setiap modul dapat kembali ke dashboard untuk memilih menu berikutnya.

## Isi Diagram 2: Pertukaran Data

Sequence diagram ini menjelaskan alur data antara Admin, sistem web Laravel, database, dan perangkat ESP32:

1. Admin menyimpan setpoint, mode, atau perintah dosing dari halaman kontrol.
2. Sistem menyimpan konfigurasi/perintah ke database.
3. ESP32 melakukan polling `GET /api/hydroponic/config` secara berkala dengan API Key.
4. Sistem membaca konfigurasi dan perintah dari database, lalu mengirimkannya ke ESP32.
5. ESP32 menjalankan pompa dosing, lalu melaporkan hasil melalui `POST /api/dosing/log`.
6. ESP32 juga mengirim data sensor melalui `POST /api/sensor/store`.
7. Dashboard mengambil data terbaru dari database dan menampilkannya kepada admin.

## Caption Siap Pakai

**Gambar 1.** Diagram Alur Sistem Admin BRMP Hortikultura.

**Gambar 2.** Diagram Alur Pertukaran Data antara Admin, Sistem Web, Database, dan Perangkat ESP32.

## Catatan untuk Laporan

- Role `admin` memiliki akses penuh dan satu-satunya role yang dapat membuka halaman **Kelola Web** (`/admin`) untuk mengelola pengguna dan varietas tanaman. Role `petugas_lapangan` memiliki akses operasional yang sama (dosing pump, riwayat sensor, catatan & panen, export CSV), tetapi tidak dapat mengelola akun maupun varietas.
- Seluruh halaman utama memerlukan autentikasi dan verifikasi email.
- Endpoint perangkat (`/api/sensor/store`, `/api/hydroponic/config`, `/api/dosing/log`) dilindungi API Key.
- Panel kontrol **Media Cocopeat** (mode, jadwal penyiraman, pompa manual, dan threshold) sudah aktif dan disimpan di tabel `cocopeat_settings`. Perangkat ESP32 mengambil konfigurasi melalui `GET /api/cocopeat/config` (API key), sehingga firmware cocopeat perlu memakai endpoint tersebut agar perubahan benar-benar diterapkan ke relay.
- Data Media Cocopeat pada dashboard juga masih berupa data contoh statis dan belum terhubung ke sensor.

## Cara Merender Ulang

Prasyarat: Node.js, dependensi proyek sudah terpasang (`npm install`), dan koneksi internet untuk mengambil Mermaid dari CDN.

```bash
node docs/diagrams/render.cjs
```

Alternatif tanpa terminal: buka `alur-sistem-admin.mmd` dan `alur-data-esp32.mmd` di <https://mermaid.live>, lalu ekspor ke PNG atau SVG.

## Sumber Implementasi

- `routes/web.php`
- `routes/api.php`
- `app/Http/Controllers/HydroponicController.php`
- `app/Http/Controllers/Api/HydroponicDeviceController.php`
- `app/Http/Controllers/Api/SensorDataController.php`
- `resources/views/dashboard.blade.php`
- `resources/views/control.blade.php`
- `resources/views/history.blade.php`
- `resources/views/plant-log.blade.php`
