# Wiring Final Hidroponik (terpasang & teruji)

ESP32 38-pin + 2 relay single channel `SRD-05VDC-SL-C` + LM2596 + level shifter BSS138.

## Firmware yang harus cocok

```cpp
PIN_PUMP_A = 25    PIN_PUMP_B = 33
RELAY_ACTIVE_LOW 1     // jangan diubah walau pakai shifter
RELAY_SELFTEST 0
```

## 1. Jalur +12V (pompa)

```text
PSU 12V (+) ──┬── LM2596  IN+
              ├── Relay A  COM ──[kontak]── NO ──► Pompa A (+)
              └── Relay B  COM ──[kontak]── NO ──► Pompa B (+)
```

## 2. Jalur +5V (LM2596 diset 5.1V)

```text
LM2596 OUT+ ──┬── ESP32 pin "5V"
              ├── Relay A VCC
              ├── Relay B VCC
              ├── LCD VCC
              ├── pH VCC
              └── Shifter HV
```

## 3. Jalur 3.3V (dari board ESP32)

```text
ESP32 pin "3V3" ──┬── RTC VCC
                  ├── TDS VCC
                  └── Shifter LV
```

## 4. GND bersama (satu titik / bintang)

```text
PSU 12V (−) ──┬── LM2596  IN− dan OUT−
              ├── ESP32 GND
              ├── Relay A GND, Relay B GND
              ├── LCD GND, RTC GND, pH GND, TDS GND
              ├── Shifter GND (dua-duanya)
              └── Pompa A (−), Pompa B (−)
```

## 5. Jalur sinyal

```text
GPIO 25 ──► LV1 ─[shifter]─ HV1 ──► Relay A IN
GPIO 33 ──► LV2 ─[shifter]─ HV2 ──► Relay B IN

GPIO 32 ◄── pH Po
GPIO 35 ◄── TDS out
GPIO 21 ◄─► LCD SDA + RTC SDA
GPIO 22 ◄─► LCD SCL + RTC SCL
LV3 / LV4 / HV3 / HV4 ── kosong
```

## 6. Tabel ringkas

| Modul | Pin | Ke |
| --- | --- | --- |
| Relay A | VCC / GND / IN | 5V / GND / **HV1** |
| Relay B | VCC / GND / IN | 5V / GND / **HV2** |
| Relay A | COM / NO | PSU (+) / Pompa A (+) |
| Relay B | COM / NO | PSU (+) / Pompa B (+) |
| Relay A/B | NC | **tidak dipakai** |
| Shifter | LV / HV / GND×2 | 3V3 / 5V / GND bersama |
| Shifter | LV1 / HV1 | GPIO 25 / Relay A IN |
| Shifter | LV2 / HV2 | GPIO 33 / Relay B IN |
| pH PH-4502C | V+ / GND / Po | 5V / GND / GPIO 32 |
| TDS SEN0244 | VCC / GND / out | **3V3** / GND / GPIO 35 |
| LCD I2C | VCC / GND / SDA / SCL | 5V / GND / GPIO 21 / 22 |
| RTC DS3231 | VCC / GND / SDA / SCL | **3V3** / GND / GPIO 21 / 22 |
| ESP32 | 5V / GND | LM2596 OUT+ / GND bersama |

## 7. Patokan hasil

| Kondisi | LED hijau | LED merah | Pompa |
| --- | --- | --- | --- |
| Idle / tanpa perintah | ON (normal) | **OFF** | **mati** |
| Dosing dari web | ON | **ON** | nyala, lalu mati sendiri |

| Titik ukur | Nilai benar |
| --- | --- |
| LM2596 OUT+ – OUT− | 5.0–5.1V |
| Shifter LV | 3.3V |
| Shifter HV | 5V |
| Relay IN saat idle | **±5V** |
| Relay IN saat dosing | **≈0V** |

## 8. Jangan

1. `LV` shifter jangan diberi 5V.
2. `HV1`/`LV1` jangan tertukar.
3. USB laptop + LM2596 ke pin 5V jangan bersamaan.
4. Jangan pakai `NC` relay untuk pompa.
5. 12V dan arus pompa jangan lewat breadboard.
