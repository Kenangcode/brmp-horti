# Wiring Hidroponik (ESP32 38-pin, DFT)

Ringkasan kabel untuk firmware `firmware/hidroponik/hidroponik.ino`.
Semua nomor pin mengikuti **label GPIO di board**, bukan urutan posisi pin.

## 0. Wiring lengkap dalam satu gambar (dengan LM2596)

Tiga jalur utama: **+12V**, **+5V**, dan **GND bersama**. Semua GND wajib bertemu
di satu titik (bintang), bukan berantai dari modul ke modul.

```text
JALUR +12V
PSU 12V (+) ──┬── LM2596  IN+
              ├── Relay A  COM ──[kontak]── NO ──► Pompa A (+)
              └── Relay B  COM ──[kontak]── NO ──► Pompa B (+)

JALUR +5V  (hasil LM2596, diset 5.1V)
LM2596 OUT+ ──┬── ESP32  pin "5V"
              ├── Relay A  VCC
              ├── Relay B  VCC
              ├── LCD I2C  VCC
              └── pH PH-4502C  VCC

JALUR 3.3V  (dari board ESP32)
ESP32 pin "3V3" ──┬── RTC DS3231  VCC
                  └── TDS SEN0244  VCC

JALUR GND bersama (bintang)
PSU 12V (−) ──┬── LM2596  IN− dan OUT−
              ├── ESP32   GND
              ├── Relay A GND,  Relay B GND
              ├── LCD GND, RTC GND, pH GND, TDS GND
              └── Pompa A (−), Pompa B (−)
```

Sinyal (jalur tipis, hanya sinyal — bukan daya):

| Dari modul | Ke ESP32 | Catatan |
| --- | --- | --- |
| Relay A `IN` | **GPIO 25** | LOW = pompa A nyala |
| Relay B `IN` | **GPIO 33** | LOW = pompa B nyala |
| pH `Po` | **GPIO 32** | ADC1 |
| TDS `A` | **GPIO 35** | ADC1, input-only |
| LCD + RTC `SDA` | **GPIO 21** | bus I2C bersama |
| LCD + RTC `SCL` | **GPIO 22** | bus I2C bersama |

### Urutan menyetel LM2596 (jangan dilewati)

1. **PSU mati.** Sambung hanya `IN+` ke PSU (+) dan `IN−` ke PSU (−).
2. Nyalakan PSU. Ukur `OUT+`–`OUT−` dengan multimeter, **putar potensiometer
   sampai 5.1V** (5.3V masih aman; jangan 6V).
3. **Matikan PSU**, baru sambung `OUT+` ke pin `5V` board, relay `VCC`, LCD `VCC`,
   pH `VCC`. `OUT−` ke jalur GND bersama.
4. Nyalakan lagi, ukur pin `5V` board: harus **≥4.9V** dan tidak turun di bawah
   4.7V saat relay menarik.

⚠️ **Jangan pernah** menyambung USB laptop dan `OUT+` LM2596 ke pin `5V` bersamaan —
dua sumber daya bertabrakan dan bisa merusak board/chip USB.

### Terminal relay: jangan tertukar

| Terminal | Coil mati | Coil aktif | Dipakai? |
| --- | --- | --- | --- |
| `COM` | kutub bersama | kutub bersama | **wajib** ke PSU (+) |
| **`NO`** | terbuka | tertutup | **ya** → pompa (+) |
| `NC` | **tertutup** | terbuka | **jangan** (pompa nyala terus) |

### Tambahan yang disarankan

- **Elektrolitik 470–1000 µF/16V** di `OUT+`–`OUT−` LM2596 dan satu lagi di
  `VCC`–`GND` tiap modul relay (menahan lonjakan arus coil, lihat bagian 2c).
- **Sekring 2A** di `PSU (+)` sebelum bercabang.
- Kabel 12V pompa dan kontak relay **jangan lewat breadboard**; pakai terminal
  atau solder. Breadboard hanya untuk sinyal.

## 1. Tabel sambungan

| Komponen | Pin di modul | Ke ESP32 | Catatan |
| --- | --- | --- | --- |
| Relay A (**1 channel**) | `IN` | **GPIO 25** | Pompa dosing **A** (nutrisi A) |
| Relay A (1 channel) | `VCC` | **5V** | coil 5V, `SRD-05VDC-SL-C` |
| Relay A (1 channel) | `GND` | **GND** | |
| Relay B (**1 channel**) | `IN` | **GPIO 33** | Pompa dosing **B** (nutrisi B) |
| Relay B (1 channel) | `VCC` | **5V** | coil 5V |
| Relay B (1 channel) | `GND` | **GND** | |
| Sensor pH (PH-4502C) | `Po` (analog out) | **GPIO 32** | ADC1 — lihat bagian 3 soal tegangan |
| Sensor pH | `VCC` | **5V** | |
| Sensor pH | `GND` | **GND** | |
| Sensor TDS (SEN0244) | `A` (analog out) | **GPIO 35** | ADC1, input-only |
| Sensor TDS | `VCC` | **3.3V** | diberi 3.3V agar output tetap < 3.3V |
| Sensor TDS | `GND` | **GND** | |
| LCD 16x2 + I2C | `SDA` | **GPIO 21** | alamat 0x27 atau 0x3F (dipindai otomatis) |
| LCD 16x2 + I2C | `SCL` | **GPIO 22** | |
| LCD 16x2 + I2C | `VCC` | **5V** | |
| LCD 16x2 + I2C | `GND` | **GND** | |
| RTC DS3231 | `SDA` | **GPIO 21** | alamat 0x68 (harus muncul saat perintah `I`) |
| RTC DS3231 | `SCL` | **GPIO 22** | |
| RTC DS3231 | `VCC` | **3.3V** | jangan 5V |
| RTC DS3231 | `GND` | **GND** | |
| ESP32 board | `5V` | keluaran LM2596 **5V** | hanya salah satu: USB **atau** LM2596 |
| ESP32 board | `GND` | **GND** bersama | semua GND harus satu titik |

LCD dan RTC berbagi bus I2C yang sama (21/22). Dua-duanya sudah punya pull-up
4.7k di modulnya, jadi tidak perlu tambahan.

## 2. Jalur daya (12V -> 5V)

```text
PSU 12V (+) ---+---> COM relay A ; NO relay A ---> Pompa A (+)
               +---> COM relay B ; NO relay B ---> Pompa B (+)

PSU 12V (+) ---> input LM2596 ; output LM2596 (set 5.0V) ---> ESP32 5V + relay VCC + LCD VCC
PSU 12V (-) ---> GND bersama: LM2596 GND, ESP32 GND, relay GND, semua sensor GND, pompa (-)
```

- Pakai kontak **NO (normally open)** supaya pompa mati total saat alat tanpa daya.
- **`COM` wajib disambung.** Relay hanya saklar: kontak `COM`–`NO` menutup saat coil
  aktif. Tanpa kabel di `COM`, pompa tetap mati walau relay berbunyi klik.
  Urutannya: **`PSU 12V (+) -> COM`**, **`NO -> Pompa (+)`**, **`Pompa (-) -> PSU (-)`**.
  Hanya **satu** kabel yang diputus relay — jangan pernah `+12V` dan `GND` dua-duanya
  lewat relay (kontak akan short).
- `RELAY_ACTIVE_LOW 1` di firmware = modul relay **active-LOW** (LOW = pompa nyala).
  Kalau relay-mu justru nyala saat pin HIGH, ubah jadi `0`.
- **Modul terpasang (terverifikasi):** `SRD-05VDC-SL-C`, active-LOW — `IN` disentuh ke
  `GND` = klik, `IN` ke `5V` = diam. Jadi tetap pakai `RELAY_ACTIVE_LOW 1`.
- **Pin relay dipindah** dari `GPIO 26`/`27` ke **`GPIO 25`** (pompa A) dan
  **`GPIO 33`** (pompa B), karena jalur 26/27 tidak menggerakkan relay walau modul
  sudah terbukti aktif. Kedua pin baru aman: bukan strapping pin, bukan input-only.
  Kalau relay ini masih tidak klik di pin baru, lihat bagian 7.
- Kalau modul relay punya jumper `JD-VCC` dan kamu memberi daya coil terpisah,
  lepas jumper dan beri `JD-VCC` = 5V, `VCC` = 3.3V.

## 2b. Brownout (tegangan turun) saat WiFi menyala

Gejala di Serial Monitor:

```text
[LCD] 16x2 ditemukan di 0x27
E BOD: Brownout detector was triggered
rst:0x3 (SW_RESET)  ->  boot loop
```

Artinya 5V turun di bawah ambang saat **radio WiFi menyala** (lonjakan ±400–500 mA),
bukan kabel I2C salah (kalau salah, `0x27` tidak akan muncul).

Penyebab dan solusinya, berurutan:

| Penyebab | Solusi |
| --- | --- |
| Daya dari port USB laptop (arus terbatas) | Pakai adaptor 5V ≥2A atau LM2596 5V |
| Kabel USB tipis/panjang, drop tegangan | Kabel pendek & tebal, atau lepas USB saat operasi |
| Tidak ada kapasitor penahan | Tambah **470–1000 µF/16V** di 5V–GND dekat board + 100 nF |
| Daya pancar WiFi maksimum | Firmware sudah menurunkan ke `WIFI_POWER_8_5dBm` |

Yang **jangan** dilakukan: mematikan brownout detector di kode
(`WRITE_PERI_REG(RTC_CNTL_BROWN_OUT_REG, 0)`). Itu hanya menyembunyikan gejala;
board tetap bisa reset acak atau kehilangan data.

Cek cepat: ukur pin 5V board saat WiFi connect. Di bawah 4.7V = suplai kurang.

## 2c. Brownout karena coil relay (kasus terkonfirmasi di alat ini)

Gejala yang terekam di lapangan:

```text
[BOOT] reset sebelumnya: BROWNOUT: tegangan turun (9)
[LCD] 16x2 ditemukan di 0x27
E BOD: Brownout detector was triggered     <- berulang, boot loop
```

- LCD **berhenti** di `TES RELAY A: ON` / `TES RELAY B: ON`, tidak pernah sampai
  `Tes relay selesai` dan tidak pernah menampilkan `pH… TDS…`.
- LED **merah** modul relay menyala **terus** (bukan berkedip): tiap boot firmware
  menyalakan kanal A, board mati sebelum sempat mematikannya.
- Relay **tidak berbunyi klik**: coil hanya dapat pulsa pecahan detik, armature tidak
  sempat tertarik penuh.

Artinya sinyal `IN` **sudah** sampai ke modul; yang gagal adalah **arus coil**
(±70–90 mA ditambah backlight LCD ±120 mA) sehingga 5V jatuh dan board reset.
Coil relay **tidak** bisa digantikan PSU 12V — PSU 12V hanya memutar pompa.

**Diagnosa tanpa Serial Monitor:** LCD menampilkan `BOOT #n` + sebab reset selama
2–4 detik setiap nyala, misal `BOOT #1 / POWER-ON`, lalu `BOOT #3 / DAYA KURANG 5V!`.
Nomor yang terus naik dan `DAYA KURANG 5V!` berulang = catu daya jatuh (brownout).
Bila sudah 3× brownout, tes relay dilewati otomatis (`Tes relay lewat`) supaya alat
tetap bisa boot dan menampilkan status sensor.

Urutan perbaikan:

| Langkah | Tindakan |
| --- | --- |
| 1 | Uji tanpa relay: cabut `VCC` relay, colok ulang daya. Kalau LCD sampai `pH… TDS…`, penyebabnya pasti beban coil |
| 2 | Adaptor 5V **≥2A** + kabel USB pendek/tebal (charger 1A sering tidak cukup) |
| 3 | Modul ber-jumper `JD-VCC`: lepas jumper, `VCC` = 3.3V, `JD-VCC` = 5V dari adaptor terpisah |
| 4 | Elektrolitik **470–1000 µF/16V** di `VCC`–`GND` modul relay |
| 5 | Rangkaian final: LM2596 dari PSU 12V ≥2A, output diset **5.1V**, GND bintang |
| 6 | Hindari breadboard untuk jalur 5V relay (kontak pegas menambah drop); solder atau terminal |

## 3. Penting: tegangan ke pin ADC

ADC ESP32 hanya aman sampai **3.3V**.

- **pH**: output modul bisa naik di atas 3.3V saat cairan sangat asam. Ukur dulu
  dengan multimeter. Kalau pernah > 3.3V, pasang pembagi 10k/10k, lalu kalibrasi
  ulang (`PH_VOLT_AT_4_01` / `PH_VOLT_AT_6_86` akan jadi sekitar setengahnya).
  Nilai sekarang `3.05V` (pH 4.01) dan `2.50V` (pH 6.86) = modul diberi **5V
  tanpa pembagi**.
- **TDS**: beri VCC **3.3V** (bukan 5V) supaya output tetap di bawah 3.3V.
  Output normal 0–2.3V.

## 3b. LCD 5V dan level logika I2C

LCD 16x2 (HD44780) memang dirancang untuk **5V** (4.5–5.5V). Di 3.3V karakter
biasanya samar atau tidak terlihat. Arusnya kecil (±20–30 mA), jadi bukan beban
berat untuk LM2596.

Yang perlu diperhatikan bukan daya LCD, melainkan **tegangan jalur I2C**:

```text
Modul LCD I2C punya pull-up SDA/SCL ke VCC modul.
VCC = 5V  ->  SDA/SCL idle ~5V  ->  masuk ke GPIO 21/22 ESP32
GPIO ESP32 tidak 5V-tolerant (maks 3.6V).
```

Pilihan, dari paling aman:

| Pilihan | Cara | Keterangan |
| --- | --- | --- |
| A. Level shifter | LCD VCC 5V + modul I2C level shifter BSS138 2 channel di SDA/SCL | Kontras penuh, pin ESP32 tetap 3.3V |
| B. LCD 3.3V | Pindah VCC LCD ke 3.3V, putar potensiometer kontras | Tanpa komponen tambahan, tapi tulisan bisa samar |
| C. Langsung 5V | Seperti banyak tutorial | Berjalan, tetapi di luar spesifikasi pin |

Cek cepat: ukur `SDA` (GPIO 21) saat idle dengan multimeter.
- ±5V -> pakai level shifter (atau coba opsi B)
- ±3.3V -> aman

Jangan mencampur: LCD diberi 5V tetapi pull-up-nya dilepas agar bus jadi 3.3V.
PCF8574 pada VCC 5V butuh logika HIGH ±3.5V, sehingga 3.3V dari ESP32 jadi
marginal dan bisa gagal membaca.

## 4. Posisi probe (sesuai kondisi lapangan)

```text
[Tandon larutan] --dosing A+B--> [Tandon] --diaduk manual--> [Pipa DFT] --> tanaman
      ^ TDS probe di sini                                  ^ pH probe di sini
```

- **TDS di tandon**, **pH di pipa DFT**. Nilai pH di titik pakai selalu tertinggal
  dari kondisi tandon (ada jeda aliran).
- Nutrisi AB mix diaduk **manual**, bukan oleh pompa. Firmware menahan dosing
  otomatis selama status "menunggu diaduk" aktif di web.

## 5. Pin yang jangan dipakai

### GPIO 34, 35, 36, 39 — HANYA untuk input (sensor analog)

Keempat pin ini tidak punya driver output dan tidak punya pull-up internal.
Artinya:

| Bagian rangkaian | Butuh | Boleh di 34–39? |
| --- | --- | --- |
| Sensor TDS (analog) → GPIO 35 | input | ✅ ya, ini pemakaian yang benar |
| Sensor pH (analog) → GPIO 32 | input | ✅ (32/34/36/39 sama-sama ADC1) |
| Relay A (25) / Relay B (33) | output | ❌ tidak boleh |
| LCD & RTC SDA/SCL (21/22) | dua arah (I2C) | ❌ tidak boleh |
| Buzzer / LED indikator | output | ❌ tidak boleh |
| Tombol tekan | input | ⚠️ boleh, tapi perlu resistor pull-up 10k eksternal |

Yang perlu "menyalakan" sesuatu (relay, pompa, LED, buzzer) atau yang perlu dua
arah (I2C) **tidak boleh** ditaruh di 34–39. Kesalahan umum: menambah LCD kedua
lalu menaruh SDA di GPIO 34 → bus I2C mati total.

Cadangan sensor analog berikutnya: **GPIO 34, 36, 39** (masih kosong).

### Pin lain

| Pin | Alasan |
| --- | --- |
| GPIO 6–11 | terpakai flash internal, board bisa crash |
| GPIO 0, 2, 12, 15 | strapping pin, jangan untuk relay/LED |
| GPIO 1, 3 | UART0 (Serial Monitor lewat USB), jangan dipakai komponen |

### Pin aman untuk output tambahan (board 38-pin)

```text
4, 5, 13, 14, 16, 17, 18, 19, 23, 25, 33
```


## 6. Checklist setelah kabel terpasang

Tanpa air dulu, cukup USB (lepas 5V dari LM2596):

1. Serial Monitor **115200**.
2. Ketik `I` → harus muncul `0x68` (RTC) dan `0x27`/`0x3F` (LCD).
3. Ketik `S` → `WiFi=OK API=OK RTC=OK LCD=OK jam=OK`.
4. Ketik `A500` lalu `B500` → relay A dan B "klik" 0,5 detik.
5. LCD baris 1: `pH… TDS…`; baris 2 bergantian jam/mode dan `Web: terhubung`.

Kalau `0x68` tidak muncul: SDA/SCL tertukar, VCC DS3231 belum 3.3V, atau pull-up
kurang (coba lepas LCD lalu scan ulang).

## 7. Relay tidak klik sama sekali (bukan soal PSU)

Klik relay hanya butuh `VCC 5V` + `GND` + `IN`. PSU 12V hanya menentukan pompa
berputar, jadi relay tetap wajib klik walau PSU belum dipasang.

Urutan pemeriksaan (berhenti di langkah pertama yang gagal):

1. **LED power di modul relay menyala?** (biasanya hijau)
   Tidak menyala → modul belum dapat 5V/GND, lanjut langkah 2.
2. **Ukur `VCC` modul terhadap `GND` modul = 5.0V?**
   - 3.3V → VCC salah colok ke pin `3V3`; pindah ke pin `5V`.
   - 0V → jalur putus. Di breadboard, **relay merah daya terbelah dua** di tengah;
     sambung dengan jumper antar-bagian, dan pastikan jumper tidak masuk satu lubang
     meleset.
3. **Tes jumper (tanpa upload, tanpa laptop):** cabut kabel `IN` dari ESP32, lalu
   sentuhkan ujung `IN` ke `GND` → dengar klik, lalu ke `5V` → dengar klik.

| Hasil tes jumper | Arti |
| --- | --- |
| Klik saat `IN` = GND | modul **active-LOW** (sesuai `RELAY_ACTIVE_LOW 1`) → masalahnya di kabel/GPIO, bukan polaritas |
| Klik saat `IN` = 5V | modul **active-HIGH** → ubah `#define RELAY_ACTIVE_LOW 1` jadi `0` |
| Tidak klik dua-duanya | modul rusak / coil bukan 5V (`SRD-12VDC-SL-C`) / `GND` modul lepas |

4. Jika klik saat GND tapi firmware tidak mengklik, ukur `D25`/`D33` terhadap `GND`
   saat LCD menampilkan `Dosing A+B`: harus ~0V saat menyala dan 3.3V saat diam.
   Tetap 3.3V terus → kabel `IN` tidak benar-benar tersambung ke `D25`/`D33`.
5. Modul 1 channel dengan jumper `JD-VCC`: pastikan jumper terpasang (mode normal)
   atau `JD-VCC` diberi 5V bila dilepas.

## 7b. Pompa nyala terus (relay selalu menutup)

Rele bukan penyebab di firmware: relay hanya dinyalakan oleh dosing manual, dosing
otomatis, atau jadwal. **Di mode manual firmware tidak pernah menyalakan pompa.**
Kalau pompa tetap berputar saat mode manual dan alat idle, penyebabnya ada di dua hal
berikut.

| Kemungkinan | Tanda | Perbaikan |
| --- | --- | --- |
| Kabel pompa terpasang di **`NC`** (normally closed) | LED modul **mati** tapi pompa jalan; pompa justru **berhenti** saat dosing | pindah kabel pompa dari `NC` ke **`NO`** |
| `IN` ditahan **LOW** terus (kabel `IN` nyasar ke jalur GND) | LED **merah** modul menyala terus | pindahkan `IN` ke `GPIO 25` / `GPIO 33` |

Cara membedakan `COM`/`NO`/`NC` tanpa multimeter saat coil mati:

| Pasangan | Kondisi coil mati |
| --- | --- |
| `COM` - `NC` | **tersambung** (bunyi continuity) |
| `COM` - `NO` | **terbuka** (tidak bunyi) |

Uji cepat: cabut kabel `IN` dari ESP (VCC/GND tetap).

- Pompa **tetap** jalan → kabel pompa ada di `NC` → pindah ke `NO`.
- Pompa **berhenti** → `IN` tadinya ditahan LOW → perbaiki jalur `IN`.

Tombol "Pengadukan Selesai" hanya membuka penahan dosing otomatis; tombol itu
memang **tidak** mematikan relay yang sedang menutup.

## 7c. Modul relay 5V tidak mau mati walau GPIO sudah HIGH (3.3V)

Kasus nyata di alat ini: wiring sudah benar (`COM` di +12V, pompa di `NO`, `IN` di
`GPIO 25`/`33`), tetapi **pompa tetap berputar dan LED merah modul menyala terus**.
Penyebabnya bukan kode dan bukan polaritas, melainkan **level tegangan**.

```text
Rangkaian input modul relay opto:
VCC(5V) --[1k]-- LED opto -- IN

IN = 0V    -> arus (5-1.2)/1k  = 3.8 mA  -> LED penuh  -> relay ON
IN = 5V    -> arus 0 A                  -> LED mati    -> relay OFF
IN = 3.3V  -> arus (5-1.2-3.3)/1k = 0,5 mA -> LED nyala samar -> relay bisa TETAP ON
```

GPIO ESP32 hanya keluar **3.3V**, jadi kondisi "OFF" tidak tercapai: coil tetap
tertarik, kontak `COM`-`NO` menutup terus, pompa jalan terus, dan menekan tombol
apa pun di web tidak berpengaruh.

Cek cepat dengan multimeter (alat idle, mode manual):

| Tegangan `IN` modul | Arti |
| --- | --- |
| ±3.3V dan relay **masih** aktif | persis kasus ini -> butuh driver (di bawah) |
| ±0V | kabel `IN` nyasar ke GND, bukan ke GPIO |
| ±5V | modul seharusnya OFF, cek kabel pompa (`NC`?) |

Solusi, dari paling disarankan:

| Solusi | Cara | Firmware |
| --- | --- | --- |
| **A. Transistor NPN** | `GPIO --1k-- B`, `C -> IN`, `E -> GND`, plus `10k` B->GND | `RELAY_ACTIVE_LOW` jadi **0** (logika terbalik) |
| **B. Level shifter BSS138** | LV = 3.3V + GPIO, HV = 5V + `IN` | tidak berubah (`1`) |

**Solusi terpilih di alat ini: B (level shifter BSS138, 2 channel).** Kode tidak diubah,
`RELAY_ACTIVE_LOW` tetap `1`. Wiring modul shifter:

```text
Modul level shifter BSS138 (2 channel)
  LV  ── ESP32 3V3          HV  ── LM2596 OUT+ (5V)
  GND ── ESP32 GND          GND ── GND bersama
  LV1 ── GPIO 25            HV1 ── Relay A IN
  LV2 ── GPIO 33            HV2 ── Relay B IN
```

- Rangkaian shifter ini **tidak membalik logika**: GPIO LOW -> HV 0V -> relay ON,
  GPIO HIGH -> HV 5V -> relay benar-benar OFF. Jadi `RELAY_ACTIVE_LOW` tetap `1`.
- Kanal sisa (3 dan 4) biarkan kosong.
- Ukur hasilnya: alat idle -> `IN` harus **±5V**; saat dosing -> `IN` **≈0V**.

| C. Modul relay khusus 3.3V | ganti modul dengan yang input-nya 3.3V | tidak berubah |
| D. Modul dengan jumper `JD-VCC` | `VCC` = 3.3V, `JD-VCC` = 5V, jumper dilepas | tidak berubah |

```text
Solusi A (paling murah, 2 resistor + 1 transistor per kanal):

GPIO 25 ──[1k]──┬── B (BC547 / 2N2222, NPN)
                │
              [10k]            C ──► Relay A IN
                │              E ──► GND
               GND
```

Saat GPIO HIGH -> transistor jenuh -> `IN` ≈ 0,1V -> relay ON.
Saat GPIO LOW -> transistor mati -> `IN` ditarik 5V oleh modul -> relay OFF.

**Jangan** memakai trik "pin INPUT = OFF" (open-drain) tanpa proteksi: pin GPIO akan
menerima 5V dari pull-up modul dan melewati batas 3.6V ESP32.

## 8. Larangan

- **Jangan** memberi 5V dari LM2596 ke pin 5V board saat kabel USB masih tercolok
  (dua sumber daya bertabrakan → board/chip USB bisa rusak, gejalanya
  `Unknown USB Device (Code 43)`).
- **Jangan** memakai GPIO 34–39 untuk output (relay, LED, buzzer).
- **Jangan** menaruh probe pH/TDS di jalur 12V pompa — probe hanya ke pin ADC.
