# Firmware Hidroponik (ESP32, DFT)

Firmware modul **Media Hidroponik**: 2x pompa dosing A/B (ke tandon) + pH probe di
pipa DFT + TDS probe di tandon + LCD 16x2 I2C + RTC DS3231.

Berkas: `firmware/hidroponik/hidroponik.ino`

## Kondisi lapangan (pemasangan nyata)

```
[Tandon larutan] --dosing pump A+B--> [Tandon] --diaduk manual--> [Pipa DFT] --> tanaman
       ^ TDS probe di sini (konsentrasi)                    ^ pH probe di sini
```

- **TDS di tandon**, **pH di pipa DFT**. Artinya pH di titik pakai selalu tertinggal
  dari kondisi tandon (ada jeda aliran), jadi jangan dipakai untuk dosing pH cepat.
- Nutrisi AB mix **diaduk manual** oleh petugas, bukan oleh pompa.
- Pin ADC wajib **ADC1** (32–39). GPIO 14 dan pin ADC2 lain mati saat WiFi aktif.

## Endpoint yang dipakai

| Metode | Endpoint | Kegunaan |
| ------ | -------- | -------- |
| `GET` | `/api/hydroponic/config` | mode, `is_running`, setpoint, jadwal, `mixing.required`, perintah manual |
| `POST` | `/api/sensor/store` | kirim `type=hidroponik`, `tds_ppm`, `ph_air`, `dosing_a_aktif`, `dosing_b_aktif` |
| `POST` | `/api/dosing/log` | laporan tiap injeksi (`media: hidroponik`) |

Semua butuh header `X-API-KEY` yang sama dengan `IOT_API_KEY` di `.env`.

## Perilaku dosing

| Pemicu | Syarat | Durasi |
| ------ | ------ | ------ |
| **Manual dari web** | perintah masuk dari `/config`, alat menyala | `duration_seconds` dari perintah (1–10 dtk) |
| **Otomatis (closed-loop TDS)** | mode `auto`, alat menyala, TDS < setpoint − histeresis | `dose_duration_seconds` |
| **Jadwal AB mix** | mode `auto`, alat menyala, jam di `times` (atau interval) jatuh tempo | `schedule.duration_seconds` |

Pengaman:

- Pompa **non-blocking**; relay ditutup tepat waktu walau WiFi lambat.
- Tidak ada HTTP sama sekali selama pompa menyala (HTTPS blocking bisa membuat
  relay telat mati).
- Jeda antar pulsa 5 detik, cooldown dosing otomatis 60 detik.
- Dosing otomatis diblokir bila TDS < 50 ppm (probe lepas/rusak) atau saat
  `mixing.required` masih `true`.
- `dosing_a_aktif` / `dosing_b_aktif` dikirim memakai **latch**: data baru
  dikirim setelah pompa mati, jadi status "aktif" ditahan sampai server menjawab
  HTTP 2xx. Tanpa latch, dashboard tidak pernah melihat pompa menyala.

## Tampilan LCD 16x2

| Baris | Isi |
| ----- | --- |
| 1 | `pH6.85 TDS0820` |
| 2 | `Dosing A+B...` / `ADUK TANDON!` saat sedang terjadi; selain itu bergantian tiap 3 detik: `12:34 AUTO ON` dan `Web: terhubung` |

Ukuran layar diatur `LCD_COLS` / `LCD_ROWS` di bagian atas berkas. Bila modul
diganti **20x4**, ubah menjadi `20` dan `4` — `showLine()` otomatis memotong
teks tepat selebar layar sehingga tidak tumpah ke baris lain, dan
`updateDisplay()` hanya menulis baris yang ada.

## Pengadukan manual ("Pengadukan Selesai")

1. Setiap injeksi dilaporkan ke `/api/dosing/log` → server menandai
   `mixing_pending_since` pada tandon.
2. `/api/hydroponic/config` mengirim `mixing.required = true`. Selama itu dosing
   otomatis dan jadwal ditahan; LCD menampilkan `ADUK TANDON!`.
3. Petugas mengaduk lalu menekan **Pengadukan Selesai** di halaman Kontrol.
4. Penahanan dari server berlaku 30 menit (`HasMixingState::MIXING_HOLD_MINUTES`),
   setelah itu server mengirim `required = false` agar alat tidak terkunci
   selamanya. Sebagai cadangan offline, firmware juga menahan 90 detik
   (`MIXING_DELAY_MS`) setelah injeksi.

## Jam: RTC DS3231 + cadangan NTP

Urutan sumber waktu untuk jadwal "jam tertentu":

1. **RTC DS3231** (0x68) bila terdeteksi.
2. **NTP** (`pool.ntp.org`, WIB UTC+7) bila RTC tidak ada/rusak — alat tetap bisa
   menjalankan jadwal tanpa RTC, asalkan WiFi tersambung.
3. Tanpa RTC dan tanpa NTP: jadwal jam otomatis dinonaktifkan (jam tidak akurat).

Sinkron NTP: sekali saat boot, tiap 24 jam, dan tiap 1 menit ketika jam belum ada.

## Perintah Serial Monitor (115200)

| Ketik | Fungsi |
| ----- | ------ |
| `A500` | pompa A 500 ms |
| `B500` | pompa B 500 ms |
| `AB800` | pompa A+B 800 ms |
| `V` | cetak tegangan mentah pH & TDS (untuk kalibrasi) |
| `T` | paksa sinkron jam dari NTP |
| `TR` | cetak jam sekarang + sumbernya |
| `I` | pindai bus I2C (DS3231 harus muncul di `0x68`) |
| `S` | cetak status lengkap |

## Uji relay tanpa Serial Monitor (catu daya stopkontak)

Kalau ESP32 diberi daya dari colokan (bukan USB laptop), Serial Monitor tidak bisa
dipakai. Untuk itu ada tes relay saat boot:

```cpp
#define RELAY_SELFTEST 0   // 1 = tes relay A lalu B 1,5 detik saat boot
```

Langkah:

1. **Lepas kabel pompa dari kontak relay** (`COM`/`NO`) supaya tidak ada cairan
   yang terinjeksi saat tes.
2. Set `RELAY_SELFTEST` ke `1`, upload.
3. Pindah ke catu daya stopkontak, lepas-colok untuk mengulang tes.

Tampilan LCD dan artinya:

| LCD | Arti |
| --- | --- |
| `TES RELAY A: ON` → `OFF` | relay A harus klik 2x, LED modul menyala lalu mati |
| `TES RELAY B: ON` → `OFF` | idem untuk relay B |
| `Tes relay selesai` | boot normal dilanjutkan |

Kesimpulan diagnosis:

| Gejala | Penyebab |
| --- | --- |
| Klik tapi pompa diam | sisi 12V belum tersambung (`COM`–`NO`, PSU, polaritas pompa) |
| Tidak klik, LED modul mati | modul active-HIGH → `#define RELAY_ACTIVE_LOW 0` |
| Tidak klik, LED modul nyala | coil tidak dapat daya: VCC modul bukan 5V / relay 12V / `JD-VCC` lepas |
| Hanya satu relay yang klik | kabel `IN` tertukar atau tidak masuk (`D25` = A, `D33` = B) |

Setelah diagnosis selesai, **kembalikan `RELAY_SELFTEST` ke `0`** agar setiap boot
tidak menyala-kan pompa.

## Kalibrasi

- `PH_VOLT_AT_4_01` / `PH_VOLT_AT_6_86`: ukur tegangan pin ADC saat probe dicelup ke
  larutan buffer pH 4.01 dan 6.86, lalu isi nilainya.
- `TDS_K`: faktor koreksi, bandingkan dengan TDS meter.
- Kalau relay ternyata **active-HIGH**, ubah `#define RELAY_ACTIVE_LOW 1` menjadi `0`.

## Jika RTC tidak terdeteksi

1. Ketik `I` di Serial Monitor. Kalau `0x68` tidak muncul:
   - SDA → GPIO 21, SCL → GPIO 22 (jangan tertukar).
   - VCC DS3231 ke 3.3V, GND tersambung.
   - Modul butuh pull-up 4.7k (banyak modul sudah punya).
2. Modul yang sama juga sering bermasalah bila diparalel dengan LCD 16x2 tanpa
   pull-up yang cukup — coba lepas LCD, cek apakah `0x68` muncul.
3. Kalau `0x68` muncul tapi jam tetap kosong, ketik `T` untuk sinkron NTP.
