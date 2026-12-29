# Firmware Cocopeat (ESP32)

Firmware untuk modul **Media Cocopeat**: 3x soil moisture + TDS + TFT ST7789 + DS3231 + 3 relay.

Berkas: `firmware/cocopeat/cocopeat.ino`

## Kondisi lapangan (pemasangan nyata)

```
[Toren air khusus cocopeat] --dosing pump A+B--> [Toren] --diaduk manual--> [Solenoid valve] --> irigasi tetes ke tanaman
        ^ TDS probe di sini (konsentrasi larutan)                                ^ 3x soil moisture di media cocopeat
```

- **TDS probe di toren**, bukan di tetesan tanaman. Dosing pump menyuntik AB mix
  ke toren, lalu larutan **diaduk manual** oleh petugas (bukan oleh pompa).
- **3x soil moisture** ditanam di media cocopeat, dipakai sebagai pengaman kalau
  media mengering di antara jadwal.
- **Solenoid valve NC** (normally closed): relay diberi energi = valve terbuka =
  air mengalir; relay mati = valve tertutup. Kalau listrik/ESP32 mati, valve
  otomatis tertutup.
- **Jadwal irigasi**: valve dibuka **4 menit** setiap hari pada pukul **08:58,
  11:58, dan 15:58** (total 12 menit/hari), sisanya tertutup. Isian di web:
  jenis jadwal *Jam tertentu*, tiga jam tersebut, durasi `240` detik.

## Endpoint yang dipakai

| Metode | Endpoint | Kegunaan |
| ------ | -------- | -------- |
| `GET` | `/api/cocopeat/config` | mode, `is_running`, `pump_manual_state`, ambang, jadwal |
| `POST` | `/api/sensor/store` | kirim `type=cocopeat`, `kelembapan_tanah`, `tds_ppm`, `pompa_aktif` |

Keduanya wajib header `X-API-KEY` yang sama dengan `IOT_API_KEY` di `.env`.

## Sebelum upload

### Alamat server: web yang sudah di-deploy

Kalau memakai web yang sudah online, cukup satu baris:

```cpp
#define SERVER_BASE_URL "https://horti-sync.vercel.app"
#define USE_TLS 1
```

`localhost` **tidak bisa** dipakai ESP32, karena artinya "komputer ini sendiri".
Kalau mau uji lokal, ganti jadi IP LAN laptop (dari `ipconfig`, adapter Wi-Fi):

```cpp
#define SERVER_BASE_URL "http://192.168.43.243:8000"
#define USE_TLS 0
```

dan jalankan `php artisan serve --host=0.0.0.0 --port=8000`.

> Penting: database web online berbeda dengan database laptop. Data yang masuk
> ke `localhost` tidak akan muncul di `horti-sync.vercel.app`, dan sebaliknya.

### Wajib: server harus menerima payload tanpa `ph_tanah`

Rangkaian cocopeat tidak punya probe pH, jadi `ph_tanah` dikirim sebagai field
opsional. Pastikan versi yang ter-deploy sudah memuat perubahan itu
(`SensorDataController`), kalau belum, server membalas HTTP 422:

```json
{"errors":{"ph_tanah":["The ph tanah field is required."]}}
```

Cek cepat dari terminal:

```powershell
Invoke-WebRequest -Uri 'https://horti-sync.vercel.app/api/sensor/store' -Method POST `
  -Headers @{'X-API-KEY'='<IOT_API_KEY>'; 'Content-Type'='application/json'} `
  -Body '{"type":"cocopeat"}' -UseBasicParsing
```

Kalau balasannya hanya mengeluh `kelembapan_tanah` dan `pompa_aktif`, berarti
`ph_tanah` sudah opsional dan firmware siap dipakai.

### Pengaturan lain

1. Isi `WIFI_SSID` dan `WIFI_PASSWORD`.
2. Pastikan `API_KEY` sama dengan `IOT_API_KEY` di `.env`.
3. Kalibrasi `SOIL_RAW_DRY` / `SOIL_RAW_WET` per probe (ukur di udara kering dan di air).
4. Library Arduino: `Adafruit GFX`, `Adafruit ST7735 and ST7789`, `RTClib`, `ArduinoJson` (v7).


## Perilaku pompa

Mode **Manual** (`mode=manual`, `is_running=true`):

- `pump_manual_state=on` -> relay `RELAY_VALVE` menyala terus.
- `pump_manual_state=off`, mode diganti ke auto, atau alat dihentikan -> relay mati.
- Pengaman: pompa manual dipaksa mati setelah 10 menit menyala terus.

Mode **Otomatis** (`mode=auto`):

- Alat dianggap selalu menyala (`is_running=true` di server).
- Probe terkering di bawah `threshold_humidity` -> pompa menyala selama
  `schedule.duration_seconds`, lalu jeda 60 detik sebelum boleh menyiram lagi.
- `schedule.enabled=true` + `type=interval` -> siram tiap `interval_minutes`
  (dibatasi jendela `start_time`–`end_time` bila diisi).
- `schedule.enabled=true` + `type=times` -> siram pada jam di `times`
  (butuh RTC DS3231; satu jam hanya terpicu sekali).
- Durasi per sesi dibatasi `MAX_WATER_SECONDS = 300` detik, sama dengan batas
  maksimum di web. Jadwal lapangan 240 detik per sesi (08:58, 11:58, 15:58)
  berjalan utuh, tidak dipotong.
- Pemicu kelembapan hanya aktif bila minimal satu probe soil terbaca valid,
  sedangkan **jadwal jam tetap jalan** walau semua probe lepas.

Pompa selalu **non-blocking**: tidak ada `delay()` panjang, jadi relay ditutup
tepat waktu dan data tetap terkirim selama pompa menyala.

## Level sinyal relay: wajib level shifter 3.3V -> 5V

Sama seperti alat hidroponik: modul relay 5V (`SRD-05VDC-SL-C`, input opto)
**tidak mau benar-benar mati** bila `IN` hanya 3.3V, sehingga relay tetap menutup
dan pompa/valve menyala terus. Gejala: LED modul nyala terus, tidak ada klik, dan
tombol di web tidak berpengaruh.

Cocopeat memakai **3 relay** (`RELAY_VALVE` 25, `RELAY_DOSE_A` 26, `RELAY_DOSE_B` 27),
jadi butuh **3 kanal** -> **1 modul level shifter BSS138 4 channel** cukup.

```text
Shifter (4 ch)
  LV  ── ESP32 3V3        HV  ── 5V (LM2596 OUT+)
  GND ── GND              GND ── GND bersama
  LV1 ── GPIO 25          HV1 ── IN relay solenoid
  LV2 ── GPIO 26          HV2 ── IN relay dosing A
  LV3 ── GPIO 27          HV3 ── IN relay dosing B
  LV4/HV4             ── kosong
```

- Shifter tidak membalik logika -> `RELAY_ACTIVE_LOW 1` **tidak diubah**.
- Ukur setelah terpasang: semua `IN` relay = **±5V** saat idle (semua pompa mati).
- Total kebutuhan untuk dua alat: **2 modul** (1 hidroponik + 1 cocopeat).

## Dosing nutrisi (pompa A+B ke toren)

Nutrisi disuntik ke **toren**, bukan langsung ke media. Pompa dosing memakai
`RELAY_DOSE_A` (GPIO 26) dan `RELAY_DOSE_B` (GPIO 27).

- **Manual dari web**: tombol "Dosing Nutrisi Manual" -> perintah masuk antrian
  -> ESP32 menariknya saat polling -> lapor ke `/api/dosing/log` (`source: manual`).
- **Otomatis (closed-loop TDS)**: saat mode `auto` dan alat menyala,
  `TDS < setpoint − hysteresis` -> injeksi A+B selama `dose_duration_seconds`.
  Probe TDS diasumsikan berada di toren.
- **Pengaman**: jeda 5 detik antar injeksi, cooldown 60 detik untuk dosing
  otomatis, injeksi diblokir bila TDS < 50 ppm (probe rusak), dan solenoid
  irigasi ditahan 90 detik setelah injeksi.

## Pengadukan manual ("Pengadukan Selesai")

Nutrisi AB mix diaduk **manual** oleh petugas, bukan oleh pompa. Karena itu alat
tidak boleh menyiram atau menyuntik lagi sebelum larutan merata (TDS di toren
bisa terbaca rendah walau nutrisi sebenarnya sudah masuk → rawan over-dosing).

Alurnya:

1. ESP32 melapor selesai injeksi ke `POST /api/dosing/log` dengan
   `"media": "cocopeat"`.
2. Server menyimpan `mixing_pending_since` pada pengaturan media tersebut.
3. `GET /api/cocopeat/config` mengirim `mixing.required = true`. Selama itu,
   ESP32 menahan **irigasi otomatis** (jadwal & pemicu kelembapan) dan **dosing
   otomatis**. Pompa manual di web tetap bisa dipakai.
4. Petugas mengaduk, lalu menekan **Pengadukan Selesai** di halaman Kontrol.
5. `mixing.required` menjadi `false` dan alat berjalan normal lagi.

Pengaman bila tombol lupa ditekan: server menganggap pengadukan kedaluwarsa
setelah **30 menit** (`HasMixingState::MIXING_HOLD_MINUTES`), sehingga alat
kembali otomatis agar tanaman tidak telantar. TFT menampilkan indikator `ADUK`
oranye dan Serial mencetak `[MIXING]` setiap status berubah.


## Jeda pengiriman

| Aksi | Interval |
| ---- | -------- |
| Baca sensor | 1 detik |
| Kirim data | 10 detik |
| Polling konfigurasi | 5 detik |
| Sinkron jam RTC (NTP) | 24 jam sekali |

## Perintah Serial Monitor (115200)

Untuk menguji tanpa web:

| Ketik | Fungsi |
| ----- | ------ |
| `P3000` | buka solenoid irigasi 3 detik |
| `POFF` | tutup solenoid |
| `D3000` | injeksi nutrisi A+B ke toren 3 detik |
| `R` | uji klik relay berurutan: solenoid → pompa A → pompa B, 1 detik masing-masing |
| `Y` | uji polaritas relay: pin HIGH 1 dtk lalu LOW 1 dtk (menentukan low/high trigger) |
| `W` | uji koneksi: status WiFi, IP, RSSI, dan HTTP GET ke server |
| `T` | sinkron ulang jam RTC dari NTP |
| `TR` | cetak jam RTC sekarang |

Jam RTC diisi dari NTP (`pool.ntp.org`, zona WIB UTC+7). Waktu kompilasi
(`__DATE__`/`__TIME__`) hanya dipakai sebagai cadangan bila NTP gagal —
itu sebabnya jam bisa meleset beberapa menit kalau mengandalkannya.

