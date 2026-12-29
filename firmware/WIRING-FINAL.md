# Wiring Final — BRMP Horti (Hidroponik & Cocopeat)

Versi terpasang & teruji. Ciri khas: **level shifter BSS138 di semua jalur `IN` relay**,
karena modul relay 5V tidak mau mati bila `IN` hanya 3.3V.

---

## A. HIDROPONIK (2 relay dosing A + B)

### Jalur +12V (daya pompa)

```text
PSU 12V (+) ──┬── LM2596  IN+
              ├── Relay A  COM ──[kontak]── NO ──► Pompa A (+)
              └── Relay B  COM ──[kontak]── NO ──► Pompa B (+)
```

### Jalur +5V (LM2596 diset 5.1V)

```text
LM2596 OUT+ ──┬── ESP32  pin "5V"
              ├── Relay A  VCC
              ├── Relay B  VCC
              ├── LCD I2C  VCC
              ├── pH PH-4502C  VCC
              └── Shifter  HV
```

### Jalur 3.3V (dari board ESP32)

```text
ESP32 "3V3" ──┬── RTC DS3231  VCC
              ├── TDS SEN0244  VCC
              └── Shifter  LV
```

### GND bersama (satu titik, bintang)

```text
PSU 12V (−) ──┬── LM2596  IN− dan OUT−
              ├── ESP32 GND
              ├── Relay A GND, Relay B GND
              ├── LCD GND, RTC GND, pH GND, TDS GND
              ├── Shifter GND (dua-duanya)
              └── Pompa A (−), Pompa B (−)
```

### Jalur sinyal

```text
GPIO 25 ──► LV1 ─[shifter]─ HV1 ──► Relay A IN
GPIO 33 ──► LV2 ─[shifter]─ HV2 ──► Relay B IN

GPIO 32 ◄── pH  Po
GPIO 35 ◄── TDS A (out)
GPIO 21 ◄─► LCD SDA + RTC SDA
GPIO 22 ◄─► LCD SCL + RTC SCL
LV3/LV4/HV3/HV4 ── kosong
```

### Tabel ringkas hidroponik

| Modul | Pin modul | Ke |
| --- | --- | --- |
| Relay A | `VCC` / `GND` / `IN` | 5V / GND / `HV1` |
| Relay B | `VCC` / `GND` / `IN` | 5V / GND / `HV2` |
| Relay A | `COM` / `NO` | PSU (+) / Pompa A (+) |
| Relay B | `COM` / `NO` | PSU (+) / Pompa B (+) |
| Relay A/B | `NC` | **tidak dipakai** |
| Shifter | `LV` / `HV` / `GND`×2 | 3V3 / 5V / GND |
| Shifter | `LV1` / `HV1` | GPIO 25 / Relay A `IN` |
| Shifter | `LV2` / `HV2` | GPIO 33 / Relay B `IN` |
| pH | `V+` / `GND` / `Po` | 5V / GND / GPIO 32 |
| TDS | `VCC` / `GND` / `out` | **3V3** / GND / GPIO 35 |
| LCD | `VCC` / `GND` / `SDA` / `SCL` | 5V / GND / GPIO 21 / GPIO 22 |
| RTC | `VCC` / `GND` / `SDA` / `SCL` | **3V3** / GND / GPIO 21 / GPIO 22 |
| ESP32 | `5V` / `GND` | LM2596 `OUT+` / GND bersama |

---

## B. COCOPEAT (3 relay: valve + dosing A + B)

Sama seperti hidroponik, bedanya pin dan jumlah kanal shifter.

| Modul | Pin modul | Ke |
| --- | --- | --- |
| Relay valve | `VCC` / `GND` / `IN` | 5V / GND / `HV1` |
| Relay dosing A | `VCC` / `GND` / `IN` | 5V / GND / `HV2` |
| Relay dosing B | `VCC` / `GND` / `IN` | 5V / GND / `HV3` |
| Shifter | `LV1` / `LV2` / `LV3` | **GPIO 25** / **GPIO 26** / **GPIO 27** |
| Shifter | `HV1` / `HV2` / `HV3` | IN valve / IN dosing A / IN dosing B |
| Shifter | `LV` / `HV` / `GND`×2 | 3V3 / 5V / GND |
| Kontak | `COM` / `NO` | PSU (+) / aktuator (+) |
| TFT ST7789 | `CS` / `DC` / `RST` / `MOSI` / `SCK` | GPIO 5 / 4 / 13 / 23 / 18 |
| TDS | `out` | GPIO 35 |
| Soil 1/2/3 | `out` | GPIO 32 / 33 / 34 |

⚠️ **Valve cocopeat bertipe NC** (normally closed): relay diberi energi = valve
terbuka. Kalau relay nyangkut aktif, air mengalir terus — cabut `COM` valve bila
sedang tidak dipakai.

---

## C. Patokan hasil tes (kedua alat)

| Kondisi | LED hijau | LED merah | Aktuator |
| --- | --- | --- | --- |
| Idle / tanpa perintah | ON (normal) | **OFF** | **mati / valve tertutup** |
| Dosing dari web | ON | **ON** | nyala, lalu mati sendiri |

Angka pengukuran yang benar:

| Titik | Nilai |
| --- | --- |
| LM2596 `OUT+`–`OUT−` | 5.0–5.1V |
| Shifter `LV` | 3.3V |
| Shifter `HV` | 5V |
| Relay `IN` saat idle | **±5V** |
| Relay `IN` saat dosing | **≈0V** |

## D. Larangan

- Jangan beri `LV` shifter 5V (chip rusak).
- Jangan `HV1`/`LV1` tertukar (relay tidak akan pernah mati).
- Jangan sambung USB laptop + LM2596 ke pin `5V` bersamaan.
- Jangan pakai `NC` relay untuk aktuator (nyala/terbuka terus).
- Jangan lewatkan 12V atau arus pompa lewat breadboard.
