/**
 * BRMP Horti - Firmware Media Cocopeat (ESP32)
 *
 * 3x soil moisture (ADC) + TDS + TFT ST7789 + DS3231 + 3 relay active-LOW.
 *
 * Alur data ke web:
 *   GET  /api/cocopeat/config  -> mode, is_running, threshold, jadwal, pompa manual
 *   POST /api/sensor/store     -> { type: "cocopeat", kelembapan_tanah, tds_ppm, pompa_aktif }
 *
 * Pompa dijalankan NON-BLOCKING: tidak ada delay() panjang di dalam loop, jadi
 * relay selalu ditutup tepat waktu dan data tetap terkirim selama pompa menyala.
 */

#include <SPI.h>
#include <Adafruit_GFX.h>
#include <Adafruit_ST7789.h>
#include <Wire.h>
#include <RTClib.h>
#include <WiFi.h>
#include <WiFiClientSecure.h>   // wajib untuk ESP32: WiFi.h tidak menyertakannya
#include <HTTPClient.h>
#include <ArduinoJson.h>

// ==================== Alamat server ====================
// PENTING: ini BUKAN alamat yang kamu buka di browser (localhost:8000).
// "localhost" artinya "komputer ini sendiri", jadi dari ESP32 alamat itu
// menunjuk ke ESP32 itu sendiri dan pasti gagal.
//
// Pakai alamat yang bisa dijangkau dari jaringan:
//
// A) WEB YANG SUDAH DI-DEPLOY (ini yang dipakai sekarang):
#define SERVER_BASE_URL "https://horti-sync.vercel.app"
#define USE_TLS 1
//
// B) Uji lokal (laptop + ESP32 harus satu WiFi). Ganti dua baris di atas jadi:
//      #define SERVER_BASE_URL "http://192.168.43.243:8000"
//      #define USE_TLS 0
//    Pakai IPv4 Address laptop dari `ipconfig` (adapter Wi-Fi), BUKAN localhost.

static const char *WIFI_SSID = "GH-HORTI";
static const char *WIFI_PASSWORD = "BrmpH0rt1";
static const char *API_KEY = "brmp_horti_super_secret_key_2026";

// ==================== Pin ====================
static const uint8_t TFT_CS = 5;
static const uint8_t TFT_DC = 4;
static const uint8_t TFT_RST = 13;
static const uint8_t TFT_MOSI = 23;
static const uint8_t TFT_SCK = 18;
static const uint8_t TDS_PIN = 35;
static const uint8_t SOIL_PINS[3] = {32, 33, 34};
static const uint8_t RELAY_VALVE = 25;
static const uint8_t RELAY_DOSE_A = 26;
static const uint8_t RELAY_DOSE_B = 27;

// Modul relay: 1 = active-LOW (LOW = pompa NYALA), 0 = active-HIGH (HIGH = NYALA).
// Patokan: saat boot pompa harus MATI. Kalau justru nyala terus sejak boot,
// modul relay-mu active-HIGH -> ubah jadi 0.
#define RELAY_ACTIVE_LOW 1

// Kalibrasi soil: ganti dengan hasil ukur probe masing-masing.
static const int SOIL_RAW_DRY[3] = {3000, 3000, 3000};
static const int SOIL_RAW_WET[3] = {1500, 1500, 1500};

// ==================== Timing ====================
static const uint32_t SAMPLE_INTERVAL_MS = 1000;
static const uint32_t DISPLAY_INTERVAL_MS = 1000;
static const uint32_t SEND_INTERVAL_MS = 10000;   // kirim data tiap 10 detik
static const uint32_t POLL_INTERVAL_MS = 5000;    // ambil konfigurasi tiap 5 detik
static const uint32_t WIFI_RETRY_INTERVAL_MS = 10000;

static const uint32_t VALVE_LOCKOUT_MS = 5000;    // jeda antar pulsa pompa
static const uint32_t AUTO_WATER_COOLDOWN_MS = 60000; // jeda setelah siram otomatis
// Samakan dengan batas maksimum di web (300 detik). Jadwal lapangan memakai
// 240 detik per sesi, jadi jangan dipotong 120 detik seperti versi lama.
static const int MAX_WATER_SECONDS = 300;

// ==================== Objek ====================
Adafruit_ST7789 tft(TFT_CS, TFT_DC, TFT_MOSI, TFT_SCK, TFT_RST);
RTC_DS3231 rtc;
bool rtcOK = false;
bool uiReady = false;
bool databaseConnected = false;

#if USE_TLS
WiFiClientSecure netClient;
#else
WiFiClient netClient;
#endif

// ==================== State sensor ====================
int soilRaw[3] = {0, 0, 0};
int soilPct[3] = {0, 0, 0};
int soilMinPct = 0;      // probe terkering -> dasar keputusan penyiraman
int tdsRaw = 0;
float tdsPPM = 0.0f;

// ==================== State dari server ====================
String cocoMode = "auto";        // "auto" | "manual"
bool cocoRunning = false;        // is_running
String pumpManual = "off";       // "on" | "off"
int thresholdHumidity = 40;
int thresholdTemperature = 32;
bool scheduleEnabled = false;
String scheduleType = "interval";       // "interval" | "times"
int scheduleIntervalMinutes = 360;
String scheduleStart = "";              // "06:00"
String scheduleEnd = "";                // "18:00"
String scheduleTimes = "";              // teks mentah array JSON, mis. ["08:00","16:00"]
int scheduleDurationSec = 10;

// ==================== State pompa ====================
bool valveOpen = false;
uint32_t valveCloseAtMs = 0;            // 0 = menyala tanpa batas (pompa manual)
uint32_t valveLockoutUntilMs = 0;

uint32_t lastSampleMs = 0;
uint32_t lastDisplayMs = 0;
uint32_t lastSendMs = 0;
uint32_t lastPollMs = 0;
uint32_t lastWifiTryMs = 0;

// Penanda agar satu jadwal tidak terpicu berulang kali.
uint32_t lastIrrigationEpoch = 0;
String lastConfigSignature = "";   // agar log [CONFIG] hanya muncul saat berubah

// ==================== State dosing nutrisi (pompa A/B ke toren) ====================
// Parameter closed-loop dari server.
int setpointPpm = 1000;
int hysteresisPpm = 50;
int doseDurationSec = 3;

// Pengaman dosing.
static const uint32_t DOSING_LOCKOUT_MS = 5000;       // jeda antar injeksi
static const uint32_t AUTO_DOSE_COOLDOWN_MS = 60000;  // jeda antar injeksi otomatis
static const uint32_t MIXING_DELAY_MS = 90000;        // tahan irigasi agar nutrisi larut
static const float AUTO_MIN_TDS = 50.0f;              // di bawah ini sensor dianggap rusak

bool tdsValid = false;

bool dosingActive = false;
bool doseA = false;
bool doseB = false;
uint32_t dosingStopMs = 0;
uint32_t dosingLockoutUntilMs = 0;
uint32_t nextAutoDoseMs = 0;
uint32_t mixingUntilMs = 0;
// Diisi dari server: nutrisi baru masuk toren dan petugas belum menekan
// "Pengadukan Selesai" di web. Selama true, irigasi & dosing otomatis ditahan.
bool mixingRequiredServer = false;

long doseCommandId = -1;
String doseSource = "auto";
int doseSeconds = 0;
float dosePpmBefore = 0.0f;

// Perintah manual dari web yang belum tereksekusi (ditahan agar tidak hilang).
bool hasPendingDose = false;
long pendingDoseId = -1;
String pendingDosePump = "AB";
int pendingDoseSeconds = 0;

// ==================== Helper umum ====================
// Prototipe agar urutan definisi tidak masalah saat dikompilasi.
bool mixingActive();

String apiBase() {
  return String(SERVER_BASE_URL);
}

// Level pin untuk relay: sesuaikan dengan modul relay yang dipakai.
void setRelay(uint8_t pin, bool on) {
#if RELAY_ACTIVE_LOW
  digitalWrite(pin, on ? LOW : HIGH);
#else
  digitalWrite(pin, on ? HIGH : LOW);
#endif
}

bool beginRequest(HTTPClient &http, const String &path) {
  if (WiFi.status() != WL_CONNECTED) return false;
  if (!http.begin(netClient, apiBase() + path)) return false;
  http.setConnectTimeout(4000);
  http.setTimeout(4000);
  http.addHeader("Accept", "application/json");
  http.addHeader("X-API-KEY", API_KEY);
  return true;
}

float tdsPpmFromRaw(int raw) {
  const float voltage = (float)raw * (3.3f / 4095.0f);
  const float ppm = (133.42f * voltage * voltage * voltage
                   - 255.86f * voltage * voltage
                   + 857.39f * voltage) * 0.5f;
  return ppm > 0.0f ? ppm : 0.0f;
}

int soilPercentFromRaw(uint8_t index, int raw) {
  const int dry = SOIL_RAW_DRY[index];
  const int wet = SOIL_RAW_WET[index];
  if (dry == wet) return 0;
  long percent = ((long)raw - dry) * 100L / (wet - dry);
  if (percent < 0) percent = 0;
  if (percent > 100) percent = 100;
  return (int)percent;
}

uint32_t nowEpoch() {
  return rtcOK ? (uint32_t)rtc.now().unixtime() : (millis() / 1000UL);
}

bool valveBusy() {
  if (valveOpen) return true;
  if (valveLockoutUntilMs == 0) return false;
  return (int32_t)(millis() - valveLockoutUntilMs) < 0;
}

// ==================== Tampilan TFT ====================
#define C_BG       0x0841
#define C_PANEL    0x18E3
#define C_PANEL2   0x2124
#define C_CYAN     0x05FF
#define C_WHITE    0xFFFF
#define C_MUTED    0xBDF7
#define C_GREEN    0x07E0
#define C_ORANGE   0xFD20
#define C_RED      0xF800

void drawStaticUI() {
  tft.fillScreen(C_BG);
  tft.fillRect(0, 0, 320, 30, C_PANEL);
  tft.setTextSize(2);
  tft.setTextColor(C_CYAN);
  tft.setCursor(8, 8);
  tft.print("COCOPEAT MONITOR");
  tft.setTextSize(1);
  tft.setTextColor(C_WHITE);
  tft.setCursor(262, 11);
  tft.print("--:--");

  // Kartu TDS
  tft.fillRoundRect(7, 36, 306, 53, 7, C_PANEL2);
  tft.setTextSize(1);
  tft.setTextColor(C_CYAN);
  tft.setCursor(16, 43);
  tft.print("TDS / NUTRIENT");
  tft.setTextColor(C_MUTED);
  tft.setCursor(16, 68);
  tft.print("RAW ADC");
  tft.setTextColor(C_ORANGE);
  tft.setCursor(151, 68);
  tft.print("ESTIMASI");

  // Kartu soil
  for (uint8_t i = 0; i < 3; i++) {
    const int y = 96 + i * 42;
    tft.fillRoundRect(7, y, 306, 37, 6, C_PANEL2);
    tft.setTextSize(1);
    tft.setTextColor(C_CYAN);
    tft.setCursor(15, y + 6);
    tft.print("SOIL ");
    tft.print(i + 1);
    tft.setTextColor(C_MUTED);
    tft.setCursor(67, y + 6);
    tft.print("RAW");
    tft.setCursor(170, y + 6);
    tft.print("MOISTURE");
    tft.drawRoundRect(15, y + 22, 286, 8, 3, C_PANEL);
  }

  // Footer
  tft.fillRect(0, 226, 320, 14, C_PANEL);
  tft.setTextColor(C_MUTED);
  tft.setCursor(8, 230);
  tft.print("WiFi:");
  tft.setCursor(70, 230);
  tft.print("RTC:");
  tft.setCursor(133, 230);
  tft.print("POMPA:");
  uiReady = true;
}

void drawReadings() {
  if (!uiReady) drawStaticUI();

  char buf[24];

  // Jam
  tft.fillRect(258, 5, 58, 20, C_PANEL);
  tft.setTextSize(1);
  tft.setTextColor(C_WHITE);
  tft.setCursor(262, 11);
  if (rtcOK) {
    DateTime now = rtc.now();
    snprintf(buf, sizeof(buf), "%02d:%02d:%02d", now.hour(), now.minute(), now.second());
    tft.print(buf);
  } else {
    tft.print("RTC ERR");
  }

  // TDS
  tft.fillRect(75, 41, 235, 43, C_PANEL2);
  tft.setTextColor(C_WHITE);
  tft.setTextSize(2);
  tft.setCursor(16, 53);
  snprintf(buf, sizeof(buf), "%4d", tdsRaw);
  tft.print(buf);
  tft.setTextColor(C_ORANGE);
  tft.setCursor(151, 52);
  snprintf(buf, sizeof(buf), "%4.0f", tdsPPM);
  tft.print(buf);

  // Soil
  for (uint8_t i = 0; i < 3; i++) {
    const int y = 96 + i * 42;
    tft.fillRect(95, y + 2, 65, 17, C_PANEL2);
    tft.fillRect(224, y + 2, 78, 17, C_PANEL2);
    tft.setTextSize(2);
    tft.setTextColor(C_WHITE);
    tft.setCursor(95, y + 3);
    snprintf(buf, sizeof(buf), "%4d", soilRaw[i]);
    tft.print(buf);
    tft.setTextColor(soilPct[i] < thresholdHumidity ? C_ORANGE : C_GREEN);
    tft.setCursor(224, y + 3);
    snprintf(buf, sizeof(buf), "%3d%%", soilPct[i]);
    tft.print(buf);

    const int barX = 16;
    const int barY = y + 23;
    tft.fillRect(barX + 2, barY + 2, 282, 4, C_BG);
    const int fillWidth = soilPct[i] * 282 / 100;
    if (fillWidth > 0) {
      tft.fillRect(barX + 2, barY + 2, fillWidth, 4,
                   soilPct[i] < thresholdHumidity ? C_ORANGE : C_GREEN);
    }
  }

  // Indikator footer
  tft.fillRect(34, 228, 31, 10, C_PANEL);
  tft.setTextSize(1);
  tft.setTextColor(WiFi.status() == WL_CONNECTED ? C_GREEN : C_RED);
  tft.setCursor(36, 230);
  tft.print(WiFi.status() == WL_CONNECTED ? "ON" : "OFF");

  tft.fillRect(94, 228, 33, 10, C_PANEL);
  tft.setTextColor(rtcOK ? C_GREEN : C_RED);
  tft.setCursor(96, 230);
  tft.print(rtcOK ? "OK" : "ERR");

  tft.fillRect(174, 228, 146, 10, C_PANEL);
  tft.setTextColor(valveOpen ? C_GREEN : C_MUTED);
  tft.setCursor(190, 230);
  tft.print(valveOpen ? "ON" : "OFF");
  tft.setCursor(216, 230);
  tft.print(cocoMode == "auto" ? (cocoRunning ? "AUTO" : "AUTO-OFF") : "MANUAL");

  // Indikator pengadukan manual: nutrisi baru masuk toren, irigasi ditahan.
  tft.fillRect(260, 228, 58, 10, C_PANEL);
  if (mixingActive()) {
    tft.setTextColor(C_ORANGE);
    tft.setCursor(272, 230);
    tft.print("ADUK");
  }
}

// ==================== Kirim data sensor ====================
void kirimDataSensor() {
  if (WiFi.status() != WL_CONNECTED) {
    databaseConnected = false;
    return;
  }

  HTTPClient http;
  if (!beginRequest(http, "/api/sensor/store")) return;

  http.addHeader("Content-Type", "application/json");

  JsonDocument doc;
  doc["type"] = "cocopeat";
  doc["kelembapan_tanah"] = soilMinPct;
  doc["tds_ppm"] = tdsPPM;
  doc["pompa_aktif"] = valveOpen;
  doc["dosing_a_aktif"] = doseA;
  doc["dosing_b_aktif"] = doseB;

  String body;
  serializeJson(doc, body);

  const int code = http.POST(body);
  databaseConnected = (code >= 200 && code < 300);

  if (!databaseConnected) {
    Serial.printf("[API POST] gagal HTTP %d: %s\n", code, http.getString().c_str());
  }
  http.end();
}

// ==================== Polling konfigurasi ====================
void bacaInt(JsonVariant data, const char *key, int &target) {
  if (!data[key].isNull()) target = data[key].as<int>();
}

void terapkanKonfigurasi(JsonVariant data) {
  if (!data["mode"].isNull()) cocoMode = data["mode"].as<String>();
  if (!data["is_running"].isNull()) cocoRunning = data["is_running"].as<bool>();
  if (!data["pump_manual_state"].isNull()) pumpManual = data["pump_manual_state"].as<String>();

  bacaInt(data, "threshold_humidity", thresholdHumidity);
  bacaInt(data, "threshold_temperature", thresholdTemperature);
  bacaInt(data, "setpoint_ppm", setpointPpm);
  bacaInt(data, "hysteresis_ppm", hysteresisPpm);
  bacaInt(data, "dose_duration_seconds", doseDurationSec);

  JsonVariant jadwal = data["schedule"];
  if (!jadwal.isNull()) {
    if (!jadwal["enabled"].isNull()) scheduleEnabled = jadwal["enabled"].as<bool>();
    if (!jadwal["type"].isNull()) scheduleType = jadwal["type"].as<String>();
    bacaInt(jadwal, "interval_minutes", scheduleIntervalMinutes);
    bacaInt(jadwal, "duration_seconds", scheduleDurationSec);
    scheduleStart = jadwal["start_time"].isNull() ? String("") : jadwal["start_time"].as<String>();
    scheduleEnd = jadwal["end_time"].isNull() ? String("") : jadwal["end_time"].as<String>();

    if (jadwal["times"].is<JsonArray>()) {
      String times;
      serializeJson(jadwal["times"], times);
      scheduleTimes = times;
    } else {
      scheduleTimes = "[]";
    }
  }

  if (scheduleDurationSec < 1) scheduleDurationSec = 1;
  if (scheduleDurationSec > MAX_WATER_SECONDS) scheduleDurationSec = MAX_WATER_SECONDS;
  if (thresholdHumidity < 0) thresholdHumidity = 0;
  if (thresholdHumidity > 100) thresholdHumidity = 100;

  // Parameter nutrisi toren.
  if (setpointPpm < 100) setpointPpm = 100;
  if (setpointPpm > 3000) setpointPpm = 3000;
  if (hysteresisPpm < 10) hysteresisPpm = 10;
  if (hysteresisPpm > 500) hysteresisPpm = 500;
  if (doseDurationSec < 1) doseDurationSec = 1;
  if (doseDurationSec > 10) doseDurationSec = 10;

  // Status pengadukan manual dari server: setelah nutrisi masuk toren, alat
  // menahan irigasi & dosing otomatis sampai tombol "Pengadukan Selesai"
  // ditekan di web.
  JsonVariant aduk = data["mixing"];
  if (!aduk.isNull() && !aduk["required"].isNull()) {
    const bool baru = aduk["required"].as<bool>();
    if (baru != mixingRequiredServer) {
      Serial.printf("[MIXING] pengadukan manual: %s\n",
                    baru ? "DITAHAN (aduk lalu konfirmasi di web)" : "selesai, alat jalan lagi");
    }
    mixingRequiredServer = baru;
  }

  // Perintah dosing manual dari web (hanya diterima saat mode manual & alat menyala).
  JsonVariant perintah = data["command"];
  if (!perintah.isNull()) {
    const int seconds = perintah["duration_seconds"] | 0;
    const String pump = perintah["pump"].as<String>();

    if (seconds >= 1 && (pump == "A" || pump == "B" || pump == "AB")) {
      pendingDoseId = perintah["id"] | -1;
      pendingDosePump = pump;
      pendingDoseSeconds = seconds > 10 ? 10 : seconds;
      hasPendingDose = true;

      Serial.printf("[DOSING] perintah web #%ld diterima: %s %d dtk\n",
                    pendingDoseId, pendingDosePump.c_str(), pendingDoseSeconds);
    } else {
      Serial.println("[DOSING] perintah web tidak valid, diabaikan");
    }
  }

  // Log hanya saat berubah, supaya Serial tidak banjir tiap 5 detik.
  const String signature = cocoMode + "/" + String(cocoRunning ? 1 : 0) + "/" + pumpManual;
  if (signature != lastConfigSignature) {
    lastConfigSignature = signature;
    Serial.printf("[CONFIG] mode=%s is_running=%d pompa_manual=%s ambang=%d%% durasi=%d dtk\n",
                  cocoMode.c_str(), cocoRunning ? 1 : 0, pumpManual.c_str(),
                  thresholdHumidity, scheduleDurationSec);
  }
}

void pollingConfig() {
  if (WiFi.status() != WL_CONNECTED) return;

  HTTPClient http;
  if (!beginRequest(http, "/api/cocopeat/config")) return;

  const int code = http.GET();
  databaseConnected = (code >= 200 && code < 300);

  if (code == HTTP_CODE_OK) {
    const String payload = http.getString();
    JsonDocument doc;
    const DeserializationError err = deserializeJson(doc, payload);
    if (err) {
      Serial.printf("[API GET] JSON tidak valid: %s\n", err.c_str());
    } else {
      JsonVariant data = doc["data"];
      if (!data.isNull()) terapkanKonfigurasi(data);
    }
  } else {
    Serial.printf("[API GET] gagal HTTP %d\n", code);
  }

  http.end();
}

// ==================== Kontrol pompa (non-blocking) ====================
bool soilValid = false;
uint32_t lastAutoWaterMs = 0;
String lastTimeKey = "";   // mis. "20261210 08:00" agar jadwal jam tidak terpicu dua kali

void closeValve(const char *reason) {
  if (!valveOpen) return;

  setRelay(RELAY_VALVE, false);
  valveOpen = false;
  valveCloseAtMs = 0;
  valveLockoutUntilMs = millis() + VALVE_LOCKOUT_MS;

  Serial.printf("[POMPA] OFF (%s)\n", reason);
  kirimDataSensor();   // dashboard langsung lihat pompa mati
}

// durationMs = 0 berarti menyala tanpa batas waktu (dipakai pompa manual).
void openValve(uint32_t durationMs, const char *reason) {
  if (valveBusy()) return;
  if (dosingActive) return;   // jangan mengalirkan air saat nutrisi sedang diinjeksi

  setRelay(RELAY_VALVE, true);
  valveOpen = true;
  valveCloseAtMs = (durationMs == 0) ? 0 : millis() + durationMs;

  // Semua penyiraman (manual maupun otomatis) menggeser hitungan jadwal interval.
  lastIrrigationEpoch = nowEpoch();

  Serial.printf("[POMPA] ON (%s) %lu ms\n", reason, (unsigned long)durationMs);
  kirimDataSensor();   // dashboard langsung lihat pompa nyala
}

// Menutup pompa tepat waktu. Dipanggil setiap loop -> tidak pernah nyangkut ON.
void serviceValve() {
  if (!valveOpen) return;
  if (valveCloseAtMs == 0) return;                       // pompa manual
  if ((int32_t)(millis() - valveCloseAtMs) < 0) return;  // belum waktunya
  closeValve("durasi habis");
}

// ==================== Mode manual ====================
// Pompa manual mengikuti tombol di web. Batas aman agar tidak banjir bila
// dashboard tertutup sebelum tombol OFF ditekan.
static const uint32_t MANUAL_MAX_ON_MS = 10UL * 60UL * 1000UL;
bool manualBlocked = false;
uint32_t manualStartedMs = 0;

void serviceManualPump() {
  const bool wantOn = (cocoMode == "manual" && cocoRunning && pumpManual == "on");

  if (pumpManual == "off") manualBlocked = false;

  if (!wantOn) {
    // Mode diganti / alat dihentikan -> pompa manual ikut mati.
    if (valveOpen && valveCloseAtMs == 0) closeValve("manual dimatikan");
    return;
  }

  if (manualBlocked) return;

  if (valveOpen) {
    if (valveCloseAtMs != 0) return;   // sedang pulsa terjadwal, biarkan selesai
    if (millis() - manualStartedMs >= MANUAL_MAX_ON_MS) {
      manualBlocked = true;
      closeValve("batas manual 10 menit");
    }
    return;
  }

  if (valveBusy()) return;

  manualStartedMs = millis();
  openValve(0, "manual web");
}

// ==================== Jadwal ====================
int hhmmToMinutes(const String &value) {
  if (value.length() != 5 || value.charAt(2) != ':') return -1;
  const int h = value.substring(0, 2).toInt();
  const int m = value.substring(3, 5).toInt();
  if (h < 0 || h > 23 || m < 0 || m > 59) return -1;
  return h * 60 + m;
}

bool dalamJendelaJadwal(const DateTime &now) {
  const int start = hhmmToMinutes(scheduleStart);
  const int end = hhmmToMinutes(scheduleEnd);

  // Tanpa jam RTC atau jendela tidak lengkap: jadwal berlaku 24 jam.
  if (!rtcOK || start < 0 || end < 0) return true;

  const int current = now.hour() * 60 + now.minute();
  if (start <= end) return current >= start && current < end;
  return current >= start || current < end;   // jendela melewati tengah malam
}

bool jadwalTimesCocok(const DateTime &now) {
  if (scheduleTimes.indexOf(':') < 0) return false;

  char hhmm[6];
  snprintf(hhmm, sizeof(hhmm), "%02d:%02d", now.hour(), now.minute());
  if (scheduleTimes.indexOf(String("\"") + hhmm + "\"") < 0) return false;

  // Satu menit hanya boleh memicu sekali.
  char key[24];
  snprintf(key, sizeof(key), "%04d%02d%02d%s", now.year(), now.month(), now.day(), hhmm);
  if (lastTimeKey == key) return false;

  lastTimeKey = key;
  return true;
}

// ==================== Mode otomatis ====================
void maybeAutoControl() {
  if (cocoMode != "auto" || !cocoRunning) return;
  if (valveBusy()) return;
  if (dosingActive || mixingActive()) return;   // tunggu nutrisi larut di toren

  const uint32_t durasiMs = (uint32_t)scheduleDurationSec * 1000UL;

  // 1) Kelembapan di bawah ambang -> siram.
  //    Hanya pemicu ini yang butuh probe soil yang valid. Jadwal jam tetap
  //    jalan walau probe soil lepas, supaya tanaman tidak kering.
  if (soilValid && soilMinPct < thresholdHumidity) {
    const bool boleh =
        (lastAutoWaterMs == 0) ||
        ((uint32_t)(millis() - lastAutoWaterMs) >= AUTO_WATER_COOLDOWN_MS);

    if (boleh) {
      lastAutoWaterMs = millis();
      openValve(durasiMs, "kelembapan di bawah ambang");
      return;
    }
  }

  // 2) Jadwal berkala / jam tertentu.
  if (!scheduleEnabled) return;

  const DateTime now = rtc.now();
  if (!dalamJendelaJadwal(now)) return;

  if (scheduleType == "times") {
    if (!rtcOK) return;   // butuh jam dinding
    if (jadwalTimesCocok(now)) openValve(durasiMs, "jadwal jam");
    return;
  }

  const uint32_t intervalDetik = (uint32_t)scheduleIntervalMinutes * 60UL;
  if (intervalDetik == 0) return;

  if ((uint32_t)(nowEpoch() - lastIrrigationEpoch) >= intervalDetik) {
    openValve(durasiMs, "jadwal interval");
  }
}

// ==================== Sinkronisasi jam dari internet (NTP) ====================
// WIB = UTC+7. Ubah kalau zona waktumu berbeda.
static const long TZ_OFFSET_SECONDS = 7L * 3600L;
static const uint32_t NTP_RESYNC_INTERVAL_MS = 24UL * 60UL * 60UL * 1000UL;  // sinkron tiap 24 jam
static const uint32_t NTP_RETRY_MS = 60000UL;                                // coba lagi tiap 1 menit

uint32_t lastNtpSyncMs = 0;
uint32_t lastNtpAttemptMs = 0;

bool syncRtcFromNtp() {
  if (WiFi.status() != WL_CONNECTED) {
    Serial.println("[RTC] NTP dilewati: WiFi belum tersambung");
    return false;
  }

  configTime(TZ_OFFSET_SECONDS, 0, "pool.ntp.org", "time.google.com");

  struct tm timeinfo;
  if (!getLocalTime(&timeinfo, 10000)) {
    Serial.println("[RTC] NTP gagal (DNS/internet?). Jam RTC dibiarkan apa adanya.");
    return false;
  }

  const DateTime baru(timeinfo.tm_year + 1900, timeinfo.tm_mon + 1, timeinfo.tm_mday,
                      timeinfo.tm_hour, timeinfo.tm_min, timeinfo.tm_sec);

  if (rtcOK) {
    const DateTime lama = rtc.now();
    const long selisih = (long)baru.unixtime() - (long)lama.unixtime();

    rtc.adjust(baru);

    Serial.printf("[RTC] NTP %04d-%02d-%02d %02d:%02d:%02d (dikoreksi %ld detik dari RTC)\n",
                  baru.year(), baru.month(), baru.day(),
                  baru.hour(), baru.minute(), baru.second(), selisih);
  } else {
    Serial.println("[RTC] NTP dapat waktu, tapi modul DS3231 tidak terdeteksi");
  }

  lastNtpSyncMs = millis();
  return true;
}

void cetakJamRtc() {
  if (!rtcOK) {
    Serial.println("[RTC] modul tidak terdeteksi");
    return;
  }
  const DateTime n = rtc.now();
  Serial.printf("[RTC] sekarang %04d-%02d-%02d %02d:%02d:%02d\n",
                n.year(), n.month(), n.day(), n.hour(), n.minute(), n.second());
}

// ==================== Dosing nutrisi (pompa A/B ke toren) ====================
bool dosingBusy() {
  if (dosingActive) return true;
  if (dosingLockoutUntilMs == 0) return false;
  return (int32_t)(millis() - dosingLockoutUntilMs) < 0;
}

bool mixingActive() {
  // Penahanan dari server berlaku sampai petugas menekan "Pengadukan Selesai"
  // (server mengedaluwarsakan sendiri setelah 30 menit bila tombol terlupa).
  if (mixingRequiredServer) return true;
  if (mixingUntilMs == 0) return false;
  return (int32_t)(millis() - mixingUntilMs) < 0;
}

// Lapor satu kali injeksi ke server (dipakai untuk manual maupun otomatis).
void laporDosing(long commandId, const char *pump, const char *source,
                 int seconds, float ppmBefore, float ppmAfter) {
  if (WiFi.status() != WL_CONNECTED) return;

  HTTPClient http;
  if (!beginRequest(http, "/api/dosing/log")) return;

  http.addHeader("Content-Type", "application/json");

  JsonDocument doc;
  doc["media"] = "cocopeat";
  doc["pump"] = pump;
  doc["source"] = source;
  doc["duration_seconds"] = seconds;
  doc["ppm_before"] = ppmBefore;
  doc["ppm_after"] = ppmAfter;
  if (commandId > 0) doc["command_id"] = commandId;

  String body;
  serializeJson(doc, body);

  const int code = http.POST(body);
  Serial.printf("[DOSING] lapor %s %s %d dtk -> HTTP %d\n", source, pump, seconds, code);
  http.end();
}

void startDosing(bool a, bool b, uint32_t durationMs, long commandId,
                 const char *source, int seconds, float ppmBefore) {
  doseA = a;
  doseB = b;
  doseCommandId = commandId;
  doseSource = source;
  doseSeconds = seconds;
  dosePpmBefore = ppmBefore;

  setRelay(RELAY_DOSE_A, a);
  setRelay(RELAY_DOSE_B, b);

  dosingActive = (a || b);
  dosingStopMs = millis() + durationMs;

  Serial.printf("[DOSING] ON (%s) A=%d B=%d %d dtk\n", source, a ? 1 : 0, b ? 1 : 0, seconds);
  kirimDataSensor();
}

void stopDosing(const char *reason) {
  if (!dosingActive) return;

  // Matikan relay lebih dulu: pompa harus berhenti walau laporan HTTP gagal.
  setRelay(RELAY_DOSE_A, false);
  setRelay(RELAY_DOSE_B, false);
  dosingActive = false;

  const char *pumpLabel = (doseA && doseB) ? "AB" : (doseA ? "A" : "B");

  dosingLockoutUntilMs = millis() + DOSING_LOCKOUT_MS;

  Serial.printf("[DOSING] OFF (%s) %s\n", reason, pumpLabel);

  laporDosing(doseCommandId, pumpLabel, doseSource.c_str(), doseSeconds, dosePpmBefore, tdsPPM);

  // Tahan irigasi otomatis sebentar agar nutrisi larut merata di toren.
  mixingUntilMs = millis() + MIXING_DELAY_MS;

  if (doseSource == "auto") {
    nextAutoDoseMs = millis() + AUTO_DOSE_COOLDOWN_MS;
  }

  doseA = false;
  doseB = false;
  doseCommandId = -1;
  doseSource = "auto";
  doseSeconds = 0;
  dosePpmBefore = 0.0f;

  kirimDataSensor();
}

void serviceDosing() {
  // 1) Tutup injeksi tepat waktu.
  if (dosingActive && (int32_t)(millis() - dosingStopMs) >= 0) {
    stopDosing("durasi habis");
  }

  // 2) Eksekusi perintah manual yang tersimpan dari web.
  if (!dosingActive && hasPendingDose && !dosingBusy() && !valveOpen) {
    hasPendingDose = false;

    const bool a = pendingDosePump.indexOf('A') >= 0;
    const bool b = pendingDosePump.indexOf('B') >= 0;

    startDosing(a, b, (uint32_t)pendingDoseSeconds * 1000UL,
                pendingDoseId, "manual", pendingDoseSeconds, tdsPPM);
  }
}

// Closed-loop: jaga konsentrasi toren pada setpoint (probe TDS di toren).
void maybeAutoNutrientDose() {
  if (cocoMode != "auto" || !cocoRunning) return;
  if (dosingBusy() || dosingActive || valveOpen) return;
  // Toren masih menunggu pengadukan manual -> jangan suntik lagi (rawan over-dosis).
  if (mixingActive()) return;
  if (!tdsValid || tdsPPM < AUTO_MIN_TDS) return;

  const int lowThreshold = setpointPpm - hysteresisPpm;
  if (tdsPPM >= (float)lowThreshold) return;

  if (nextAutoDoseMs != 0 && (int32_t)(millis() - nextAutoDoseMs) < 0) return;

  Serial.printf("[DOSING] AUTO: TDS %.0f < %d -> injeksi %d dtk\n",
                tdsPPM, lowThreshold, doseDurationSec);

  startDosing(true, true, (uint32_t)doseDurationSec * 1000UL, -1, "auto", doseDurationSec, tdsPPM);
}

// ==================== Perintah Serial untuk uji hardware ====================
// "P3000" -> buka solenoid 3 detik (tanpa lewat web)
// "POFF"  -> tutup solenoid
// "D3000" -> injeksi nutrisi A+B 3 detik
// "R"     -> uji klik relay berurutan 1 detik (solenoid, pompa A, pompa B)
// "W"     -> uji koneksi: WiFi, IP, RSSI, dan HTTP ke server
// Berguna untuk memisahkan masalah rangkaian dari masalah server/WiFi.
char serialBuf[16];
uint8_t serialLen = 0;

/**
 * Uji koneksi tanpa mengubah data: cek WiFi lalu GET endpoint publik.
 * Kalau ini gagal, seluruh aktuator dari web memang tidak akan pernah jalan.
 */
void ujiKoneksi() {
  Serial.printf("[NET] WiFi=%s  IP=%s  RSSI=%d dBm  server=%s\n",
                WiFi.status() == WL_CONNECTED ? "TERSAMBUNG" : "TERPUTUS",
                WiFi.localIP().toString().c_str(),
                WiFi.RSSI(),
                SERVER_BASE_URL);

  if (WiFi.status() != WL_CONNECTED) {
    Serial.println("[NET] Belum tersambung. Cek SSID/password dan jangkauan hotspot.");
    return;
  }

  // Endpoint publik (tanpa API key) supaya tidak mengubah data apa pun.
  HTTPClient http;
  if (!http.begin(netClient, apiBase() + "/api/sensor/latest?type=cocopeat")) {
    Serial.println("[NET] http.begin gagal (memori/TLS?).");
    return;
  }

  http.setConnectTimeout(6000);
  http.setTimeout(6000);
  http.addHeader("Accept", "application/json");

  const int code = http.GET();
  Serial.printf("[NET] GET /api/sensor/latest -> HTTP %d\n", code);

  if (code == HTTP_CODE_OK) {
    const String body = http.getString();
    Serial.printf("[NET] server menjawab: %s\n", body.substring(0, 120).c_str());
    Serial.println("[NET] Koneksi ke server OK. Kalau aktuator tetap diam, masalahnya di relay/daya.");
  } else if (code < 0) {
    Serial.println("[NET] Tidak bisa menghubungi server: cek internet hotspot / DNS.");
  } else {
    Serial.printf("[NET] Server menolak (HTTP %d).\n", code);
  }

  http.end();
}

/**
 * Uji polaritas modul relay satu kanal.
 * Modul 1-channel dijual dalam dua varian: LOW trigger dan HIGH trigger.
 * Klik saat pin LOW  -> active-LOW  (setelan RELAY_ACTIVE_LOW 1 sudah benar)
 * Klik saat pin HIGH -> active-HIGH (ubah RELAY_ACTIVE_LOW jadi 0)
 */
void ujiPolaritas() {
  Serial.println("[UJI] polaritas: solenoid pin HIGH 1 dtk, lalu LOW 1 dtk");

  digitalWrite(RELAY_VALVE, HIGH);
  Serial.println("[UJI] pin = HIGH (1 dtk) -> ada klik / LED nyala?");
  delay(1000);

  digitalWrite(RELAY_VALVE, LOW);
  Serial.println("[UJI] pin = LOW  (1 dtk) -> ada klik / LED nyala?");
  delay(1000);

  setRelay(RELAY_VALVE, false);   // kembalikan ke OFF sesuai setelan sekarang

  Serial.println("[UJI] Klik saat HIGH -> modul ACTIVE-HIGH => ubah RELAY_ACTIVE_LOW jadi 0");
  Serial.println("[UJI] Klik saat LOW  -> modul ACTIVE-LOW  => setelan sekarang sudah benar");
  Serial.println("[UJI] Tidak ada klik sama sekali -> cek VCC 5V, GND bersama, dan kabel IN.");
}

/**
 * Uji klik relay tanpa HTTP dan tanpa mengubah state web.
 * Kalau relay berbunyi klik tapi pompa diam -> masalah daya pompa/katup.
 * Kalau tidak ada klik sama sekali -> VCC relay, GND, atau kabel IN.
 */
void ujiRelayKlik() {
  const uint8_t pins[3] = {RELAY_VALVE, RELAY_DOSE_A, RELAY_DOSE_B};
  const char *labels[3] = {"SOLENOID (GPIO25)", "POMPA A (GPIO26)", "POMPA B (GPIO27)"};

  Serial.println("[UJI] klik relay berurutan: solenoid, pompa A, pompa B (masing-masing 1 detik)");

  for (uint8_t i = 0; i < 3; i++) {
    setRelay(pins[i], true);
    Serial.printf("[UJI] %s NYALA (level pin=%d)\n", labels[i], digitalRead(pins[i]));
    delay(1000);

    setRelay(pins[i], false);
    Serial.printf("[UJI] %s MATI  (level pin=%d)\n", labels[i], digitalRead(pins[i]));
    delay(300);
  }

  Serial.println("[UJI] selesai.");
  Serial.println("[UJI] Tidak ada klik? cek VCC relay 5V, GND bersama, dan kabel IN1/IN2/IN3.");
  Serial.println("[UJI] Klik ada tapi pompa diam? cek sumber daya pompa/katup + relay COM-NO.");
}

void serviceSerial() {
  while (Serial.available()) {
    const char c = (char)Serial.read();

    if (c == '\r') continue;

    if (c != '\n') {
      if (serialLen < sizeof(serialBuf) - 1) serialBuf[serialLen++] = c;
      continue;
    }

    serialBuf[serialLen] = '\0';

    if (serialLen >= 2) {
      if (strcasecmp(serialBuf, "R") == 0) {
        ujiRelayKlik();
      } else if (strcasecmp(serialBuf, "Y") == 0) {
        ujiPolaritas();
      } else if (strcasecmp(serialBuf, "W") == 0) {
        ujiKoneksi();
      } else if (strcasecmp(serialBuf, "POFF") == 0) {
        valveLockoutUntilMs = 0;   // uji manual: abaikan jeda aman
        setRelay(RELAY_VALVE, false);
        valveOpen = false;
        valveCloseAtMs = 0;
        Serial.printf("[UJI] POFF -> GPIO%d=%d (pompa harus MATI)\n",
                      RELAY_VALVE, digitalRead(RELAY_VALVE));
      } else if (strcasecmp(serialBuf, "T") == 0) {
        syncRtcFromNtp();
      } else if (strcasecmp(serialBuf, "TR") == 0) {
        cetakJamRtc();
      } else if (toupper(serialBuf[0]) == 'D') {
        unsigned long ms = strtoul(serialBuf + 1, nullptr, 10);
        if (ms == 0) ms = 3000;
        if (ms > 60000) ms = 60000;

        dosingLockoutUntilMs = 0;   // uji manual: abaikan jeda aman
        hasPendingDose = false;
        startDosing(true, true, (uint32_t)ms, -1, "manual", (int)(ms / 1000), tdsPPM);
        Serial.printf("[UJI] D%lu -> pompa A+B %lu ms (relay 26/27)\n", ms, ms);
      } else if (toupper(serialBuf[0]) == 'P') {
        unsigned long ms = strtoul(serialBuf + 1, nullptr, 10);
        if (ms == 0) ms = 3000;
        if (ms > 60000) ms = 60000;

        valveLockoutUntilMs = 0;   // uji manual: abaikan jeda aman
        openValve((uint32_t)ms, "uji serial");
        Serial.printf("[UJI] P%lu -> GPIO%d=%d (pompa harus NYALA %lu ms)\n",
                      ms, RELAY_VALVE, digitalRead(RELAY_VALVE), ms);
      }
    }

    serialLen = 0;
  }
}

// ==================== Sampling sensor ====================
void bacaSensor() {
  tdsRaw = analogRead(TDS_PIN);
  tdsPPM = tdsPpmFromRaw(tdsRaw);
  tdsValid = (tdsRaw > 5 && tdsRaw < 4090);

  int minimum = 100;
  int probeValid = 0;

  for (uint8_t i = 0; i < 3; i++) {
    soilRaw[i] = analogRead(SOIL_PINS[i]);
    soilPct[i] = soilPercentFromRaw(i, soilRaw[i]);

    // Nilai mentok 0 / 4095 biasanya berarti probe lepas atau kabel putus.
    if (soilRaw[i] > 5 && soilRaw[i] < 4090) {
      probeValid++;
      if (soilPct[i] < minimum) minimum = soilPct[i];
    }
  }

  soilValid = (probeValid > 0);
  soilMinPct = soilValid ? minimum : 0;   // probe terkering menentukan penyiraman
}

void cetakStatusSerial() {
  Serial.printf("[STATUS] WiFi=%s RTC=%s DB=%s mode=%s run=%d valve=%s GPIO%d=%d dosing=%s TDS=%.0f/%d kelembapan=%d%% ambang=%d%% kondisi=%s\n",
                WiFi.status() == WL_CONNECTED ? "OK" : "OFF",
                rtcOK ? "OK" : "ERR",
                databaseConnected ? "OK" : "GAGAL",
                cocoMode.c_str(), cocoRunning ? 1 : 0,
                valveOpen ? "ON" : "OFF",
                RELAY_VALVE, digitalRead(RELAY_VALVE),
                dosingActive ? "ON" : "OFF",
                tdsPPM, setpointPpm,
                soilMinPct, thresholdHumidity,
                mixingActive() ? "TUNGGU-ADUK" : "siap");

  Serial.printf("[SENSOR] TDS raw=%d ppm=%.0f | Soil1 raw=%d %d%% | Soil2 raw=%d %d%% | Soil3 raw=%d %d%%\n",
                tdsRaw, tdsPPM,
                soilRaw[0], soilPct[0],
                soilRaw[1], soilPct[1],
                soilRaw[2], soilPct[2]);
}

// ==================== WiFi ====================
void connectWiFi() {
  WiFi.mode(WIFI_STA);
  WiFi.setAutoReconnect(true);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);

  Serial.printf("Menghubungkan ke WiFi %s", WIFI_SSID);
  const uint32_t started = millis();
  while (WiFi.status() != WL_CONNECTED && millis() - started < 15000) {
    delay(250);
    Serial.print('.');
  }
  Serial.println();

  if (WiFi.status() == WL_CONNECTED) {
    Serial.print("WiFi OK, IP: ");
    Serial.println(WiFi.localIP());
  } else {
    Serial.println("WiFi gagal; monitor tetap jalan, data dikirim saat tersambung.");
  }
}

// ==================== Setup ====================
// Tulis level OFF lebih dulu agar relay tidak "klik" saat pin menjadi OUTPUT.
void initRelay(uint8_t pin) {
#if RELAY_ACTIVE_LOW
  const uint8_t offLevel = HIGH;
#else
  const uint8_t offLevel = LOW;
#endif
  digitalWrite(pin, offLevel);
  pinMode(pin, OUTPUT);
  digitalWrite(pin, offLevel);
}


void setup() {
  Serial.begin(115200);
  delay(200);

  analogReadResolution(12);
  analogSetAttenuation(ADC_11db);
  pinMode(TDS_PIN, INPUT);
  for (uint8_t i = 0; i < 3; i++) pinMode(SOIL_PINS[i], INPUT);

  initRelay(RELAY_VALVE);
  initRelay(RELAY_DOSE_A);
  initRelay(RELAY_DOSE_B);

  SPI.begin(TFT_SCK, -1, TFT_MOSI, TFT_CS);
  tft.init(240, 320);
  tft.setRotation(3);   // 320x240 landscape
  drawStaticUI();

  Wire.begin(21, 22);
  rtcOK = rtc.begin();
  if (!rtcOK) Serial.println("RTC DS3231 tidak terdeteksi; jam tidak tersedia.");

  connectWiFi();

  Serial.print("Server tujuan: ");
  Serial.println(SERVER_BASE_URL);

#if USE_TLS
  netClient.setInsecure();   // percobaan cepat; pasang root CA untuk produksi
#endif

  // Jam: utamakan NTP. Waktu kompilasi hanya dipakai kalau NTP gagal dan
  // modul RTC memang kehilangan daya (bisa meleset beberapa menit).
  if (!syncRtcFromNtp() && rtcOK && rtc.lostPower()) {
    rtc.adjust(DateTime(F(__DATE__), F(__TIME__)));
    Serial.println("[RTC] NTP gagal; jam diatur ke waktu kompilasi (bisa meleset).");
  }

  bacaSensor();

  // Baseline jadwal interval dihitung dari saat alat menyala.
  lastIrrigationEpoch = nowEpoch();

  Serial.println("Siap. Pompa dikendalikan web (mode manual/otomatis).");
}

// ==================== Loop ====================
void loop() {
  const uint32_t nowMs = millis();

  // 0) Perintah uji dari Serial (P3000 / POFF / D3000).
  serviceSerial();

  // 1) Dosing nutrisi: tutup injeksi tepat waktu lebih dulu.
  serviceDosing();

  // 2) Pompa irigasi: tutup tepat waktu, lalu tentukan aksi berikutnya.
  serviceValve();
  serviceManualPump();

  // 2) Sampling sensor tiap detik.
  if (nowMs - lastSampleMs >= SAMPLE_INTERVAL_MS) {
    lastSampleMs = nowMs;
    bacaSensor();
  }

  // 3) Konfigurasi + keputusan otomatis.
  //    Saat pulsa berdurasi sedang berjalan, polling ditunda agar relay tetap
  //    ditutup tepat waktu; pompa manual tetap dipoll supaya tombol OFF cepat masuk.
  const bool bolehPoll = (!valveOpen || valveCloseAtMs == 0);
  if (bolehPoll && nowMs - lastPollMs >= POLL_INTERVAL_MS) {
    lastPollMs = nowMs;
    pollingConfig();
    maybeAutoNutrientDose();
    maybeAutoControl();
  }

  // 4) Kirim data ke dashboard.
  if (nowMs - lastSendMs >= SEND_INTERVAL_MS) {
    lastSendMs = nowMs;
    kirimDataSensor();
    cetakStatusSerial();
  }

  // 5) Layar.
  if (nowMs - lastDisplayMs >= DISPLAY_INTERVAL_MS) {
    lastDisplayMs = nowMs;
    drawReadings();
  }

  // 6) Sambung ulang WiFi bila terputus.
  if (WiFi.status() != WL_CONNECTED && nowMs - lastWifiTryMs >= WIFI_RETRY_INTERVAL_MS) {
    lastWifiTryMs = nowMs;
    Serial.println("WiFi terputus, mencoba menyambung ulang...");
    WiFi.reconnect();
  }

  // 7) Jam RTC: sinkron tiap 24 jam, atau tiap 1 menit kalau belum pernah berhasil.
  if (WiFi.status() == WL_CONNECTED) {
    const bool perluSinkron =
        (lastNtpSyncMs == 0) ||
        ((uint32_t)(millis() - lastNtpSyncMs) >= NTP_RESYNC_INTERVAL_MS);

    if (perluSinkron &&
        (lastNtpAttemptMs == 0 || (uint32_t)(millis() - lastNtpAttemptMs) >= NTP_RETRY_MS)) {
      lastNtpAttemptMs = millis();
      syncRtcFromNtp();
    }
  }

  delay(5);   // jeda kecil saja, bukan delay panjang
}



