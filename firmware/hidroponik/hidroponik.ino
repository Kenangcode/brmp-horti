/**
 * BRMP Horti - Firmware Media Hidroponik (ESP32, DFT)
 *
 * Rangkaian:
 *   2x relay dosing A/B (ke TANDON) + pH probe di PIPA DFT + TDS probe di TANDON
 *   + LCD 20x4 I2C + RTC DS3231.
 *
 * Alur data:
 *   GET  /api/hydroponic/config -> mode, is_running, setpoint, jadwal, mixing, perintah manual
 *   POST /api/sensor/store      -> { type: "hidroponik", tds_ppm, ph_air, dosing_a/b_aktif }
 *   POST /api/dosing/log        -> laporan setiap injeksi (memicu status "menunggu diaduk")
 *
 * Pompa dijalankan NON-BLOCKING: tidak ada delay() panjang di loop, jadi relay
 * selalu ditutup tepat waktu walau WiFi lambat.
 *
 * Catatan pin: pH & TDS WAJIB di ADC1 (32/33/34/35/36/39) karena ADC2 mati
 * saat WiFi aktif.
 */

#include <Wire.h>
#include <WiFi.h>
#include <WiFiClientSecure.h>
#include <HTTPClient.h>
#include <LiquidCrystal_I2C.h>
#include <RTClib.h>
#include <ArduinoJson.h>
#include <time.h>
#include <esp_system.h>

// ==================== WiFi & server ====================
// PENTING: ini alamat web yang sudah di-deploy, bukan localhost.
static const char *WIFI_SSID = "GH-HORTI";
static const char *WIFI_PASSWORD = "BrmpH0rt1";

static const char *API_KEY = "brmp_horti_super_secret_key_2026";
static const char *SERVER_BASE_URL = "https://horti-sync.vercel.app";

// ==================== Pin ====================
constexpr uint8_t PIN_PH = 32;          // ADC1
constexpr uint8_t PIN_TDS = 35;         // ADC1, input-only
constexpr uint8_t PIN_PUMP_A = 26;
constexpr uint8_t PIN_PUMP_B = 27;
constexpr uint8_t PIN_SDA = 21;
constexpr uint8_t PIN_SCL = 22;

// Modul relay: 1 = active-LOW (LOW = pompa NYALA). Ganti ke 0 bila active-HIGH.
#define RELAY_ACTIVE_LOW 1

// ==================== Timing ====================
constexpr uint32_t SAMPLE_INTERVAL_MS = 1000;
constexpr uint32_t SEND_INTERVAL_MS = 10000;     // kirim data tiap 10 detik
constexpr uint32_t CONFIG_POLL_MS = 5000;        // ambil konfigurasi tiap 5 detik
constexpr uint32_t PUMP_LOCKOUT_MS = 5000;       // jeda antar pulsa pompa
constexpr uint32_t PUMP_SERIAL_MAX_MS = 2000;    // batas uji pompa dari Serial
constexpr uint32_t PUMP_WEB_MAX_S = 10;          // sama dengan validasi di web
constexpr uint32_t WIFI_RETRY_MS = 5000;

// ==================== Auto dosing (closed-loop TDS) ====================
constexpr uint32_t AUTO_COOLDOWN_MS = 60000;     // jeda antar dosis otomatis
constexpr float AUTO_MIN_TDS = 50.0f;            // di bawah ini probe dianggap rusak
// Cadangan saat perangkat offline: setelah injeksi, tahan sebentar agar larutan
// sempat menyebar. Saat online, penahanan sebenarnya diatur tombol
// "Pengadukan Selesai" di web (maksimum 30 menit).
constexpr uint32_t MIXING_DELAY_MS = 90000;

// ==================== Kalibrasi ====================
// Ukur sendiri dengan larutan buffer pH 4.01 dan 6.86 (volt pada pin ADC).
constexpr float PH_VOLT_AT_4_01 = 3.05f;
constexpr float PH_VOLT_AT_6_86 = 2.50f;
constexpr float TDS_K = 1.00f;                   // koreksi hasil ukur TDS meter

// ==================== Zona waktu (WIB) ====================
constexpr long TZ_OFFSET_SECONDS = 7L * 3600L;
constexpr uint32_t NTP_RESYNC_MS = 24UL * 60UL * 60UL * 1000UL;   // sinkron tiap 24 jam
constexpr uint32_t NTP_RETRY_MS = 60000UL;                        // coba lagi tiap 1 menit

// ==================== Daya pancar WiFi ====================
// Default ESP32 = 19.5 dBm (~350 mA saat transmit). Itu lonjakan arus yang
// membuat board BROWNOUT saat catu daya mepet. 8.5 dBm = paling ringan.
// Naikkan ke WIFI_POWER_11dBm / WIFI_POWER_17dBm bila jangkauan kurang.
#define WIFI_TX_POWER WIFI_POWER_8_5dBm

// ==================== Mode uji daya ====================
// Set 0 untuk MENONAKTIFKAN WiFi sepenuhnya (firmware tetap jalan, relay &
// sensor tetap aktif). Gunanya: kalau dengan 0 alat boot normal tapi dengan 1
// selalu brownout, terbukti catu daya tidak kuat untuk radio WiFi.
// Kembalikan ke 1 setelah daya diperbaiki.
#define WIFI_ENABLED 1

// ==================== Objek ====================
RTC_DS3231 rtc;
LiquidCrystal_I2C *lcd = nullptr;
bool rtcOk = false;
bool lcdOk = false;

WiFiClientSecure netClient;

// ==================== State sensor ====================
uint16_t phRaw = 0;
uint16_t tdsRaw = 0;
float phValue = 7.0f;
float tdsValue = 0.0f;
bool tdsValid = false;

// ==================== State dari server ====================
String deviceMode = "manual";     // manual | auto
bool deviceRunning = false;
int setpointPpm = 1200;
int hysteresisPpm = 50;
int doseDurationSeconds = 3;

// Jadwal dosing AB mix (dari kartu "Jadwal Dosing AB Mix" di web)
bool scheduleEnabled = false;
String scheduleType = "interval";          // interval | times
int scheduleIntervalMinutes = 60;
String scheduleStart = "";
String scheduleEnd = "";
String scheduleTimesJson = "[]";           // mis. ["08:00","16:00"]
int scheduleDurationSec = 3;
uint32_t lastScheduleEpoch = 0;
String lastTimeKey = "";                   // mis. "20261221 08:00"

// Nutrisi baru masuk tandon dan belum diaduk -> tahan dosing otomatis.
bool mixingRequiredServer = false;
uint32_t mixingUntilMs = 0;

// ==================== State pompa ====================
bool pumpRunning = false;
bool pumpAOn = false;
bool pumpBOn = false;
uint32_t pumpStopMs = 0;
uint32_t lockoutUntilMs = 0;
uint32_t nextAutoDoseMs = 0;

// ==================== Dosis yang sedang berjalan ====================
bool doseActive = false;
long doseCommandId = -1;
String doseSource = "manual";
int doseSeconds = 0;
float dosePpmBefore = 0.0f;

// Perintah manual dari web yang belum tereksekusi (jangan sampai hilang).
bool hasPendingDose = false;
long pendingDoseId = -1;
String pendingDosePump = "AB";
int pendingDoseSeconds = 0;

// ==================== Timer loop ====================
uint32_t lastSampleMs = 0;
uint32_t lastSendMs = 0;
uint32_t lastDisplayMs = 0;
uint32_t lastConfigMs = 0;
uint32_t lastWifiAttemptMs = 0;
uint32_t lastNtpSyncMs = 0;
uint32_t lastNtpAttemptMs = 0;
bool apiOnline = false;
// Minta kirim data segera (dipakai saat pompa mulai/berhenti), tapi tetap
// ditunda sampai pompa benar-benar mati agar penutupan relay tidak terlambat.
bool immediateSend = false;

// ==================== I2C & LCD ====================
// Diagnostik: cetak semua alamat I2C yang menjawab. Kalau DS3231 (0x68) tidak
// muncul di sini, masalahnya kabel/daya, bukan kode.
void scanI2c() {
  Serial.println("[I2C] memindai bus SDA=21 SCL=22 ...");
  uint8_t found = 0;
  for (uint8_t address = 1; address < 127; address++) {
    Wire.beginTransmission(address);
    if (Wire.endTransmission() == 0) {
      Serial.printf("[I2C] ditemukan 0x%02X%s\n", address,
                    address == 0x68 ? "  <-- DS3231 RTC" : (address >= 0x20 && address <= 0x27 ? "  <-- kandidat LCD" : ""));
      found++;
    }
  }
  if (found == 0) {
    Serial.println("[I2C] tidak ada perangkat. Cek daya, SDA/SCL tertukar, atau pull-up.");
  }
}

uint8_t findLcdAddress() {
  const uint8_t ranges[][2] = {{0x20, 0x27}, {0x38, 0x3F}};
  for (uint8_t r = 0; r < 2; ++r) {
    for (uint8_t a = ranges[r][0]; a <= ranges[r][1]; ++a) {
      Wire.beginTransmission(a);
      if (Wire.endTransmission() == 0) return a;
    }
  }
  return 0;
}

void showLine(uint8_t row, const char *text) {
  if (!lcdOk) return;
  lcd->setCursor(0, row);
  lcd->print(text);
  uint8_t n = strlen(text);
  while (n++ < 20) lcd->print(' ');
}

// ==================== Jam: RTC DS3231 + cadangan NTP ====================
/**
 * Epoch waktu lokal (WIB). Dipakai untuk jadwal "jam tertentu" dan interval.
 *
 * Urutan sumber: RTC DS3231 -> NTP (bila RTC tidak terpasang/rusak) ->
 * uptime millis() (jadwal jam otomatis dinonaktifkan karena jamnya tidak akurat).
 */
uint32_t nowEpochLocal() {
  if (rtcOk) return (uint32_t)rtc.now().unixtime();

  const time_t utc = time(nullptr);
  if (utc > 1600000000) return (uint32_t)utc + (uint32_t)TZ_OFFSET_SECONDS;

  return millis() / 1000UL;
}

bool clockReady() {
  if (rtcOk) return true;
  return time(nullptr) > 1600000000;
}

bool syncTime() {
  if (WiFi.status() != WL_CONNECTED) return false;

  lastNtpAttemptMs = millis();
  configTime(TZ_OFFSET_SECONDS, 0, "pool.ntp.org", "time.google.com");

  struct tm timeinfo;
  if (!getLocalTime(&timeinfo, 10000)) {
    Serial.println("[NTP] gagal (DNS/internet?). Jam dibiarkan apa adanya.");
    return false;
  }

  // DS3231 menyimpan waktu lokal WIB, sama seperti nilai yang dipakai jadwal.
  if (rtcOk) {
    rtc.adjust(DateTime(timeinfo.tm_year + 1900, timeinfo.tm_mon + 1, timeinfo.tm_mday,
                        timeinfo.tm_hour, timeinfo.tm_min, timeinfo.tm_sec));
  }

  lastNtpSyncMs = millis();
  Serial.printf("[NTP] tersinkron %02d:%02d:%02d (RTC: %s)\n",
                timeinfo.tm_hour, timeinfo.tm_min, timeinfo.tm_sec,
                rtcOk ? "diperbarui" : "tidak ada, pakai NTP langsung");
  return true;
}

/**
 * Pecah epoch lokal menjadi komponen tanggal/jam.
 * gmtime_r dipakai karena epoch yang kita simpan SUDAH waktu lokal.
 */
void breakDownLocal(uint32_t epochLocal, struct tm &out) {
  time_t t = (time_t)epochLocal;
  gmtime_r(&t, &out);
}

void printClock() {
  if (!clockReady()) {
    Serial.println("[JAM] belum tersedia (RTC tidak ada dan NTP belum sinkron)");
    return;
  }

  struct tm parts;
  breakDownLocal(nowEpochLocal(), parts);
  Serial.printf("[JAM] %04d-%02d-%02d %02d:%02d:%02d WIB (sumber: %s)\n",
                parts.tm_year + 1900, parts.tm_mon + 1, parts.tm_mday,
                parts.tm_hour, parts.tm_min, parts.tm_sec,
                rtcOk ? "RTC DS3231" : "NTP");
}

// ==================== Relay / pompa ====================
void setPumpPin(uint8_t pin, bool on) {
#if RELAY_ACTIVE_LOW
  digitalWrite(pin, on ? LOW : HIGH);
#else
  digitalWrite(pin, on ? HIGH : LOW);
#endif
}

void stopPumps(bool useLockout) {
  setPumpPin(PIN_PUMP_A, false);
  setPumpPin(PIN_PUMP_B, false);
  pumpRunning = false;
  pumpAOn = false;
  pumpBOn = false;

  if (useLockout) lockoutUntilMs = millis() + PUMP_LOCKOUT_MS;
}

void startPumps(bool a, bool b, uint32_t durationMs) {
  pumpAOn = a;
  pumpBOn = b;
  setPumpPin(PIN_PUMP_A, a);
  setPumpPin(PIN_PUMP_B, b);
  pumpRunning = (a || b);
  pumpStopMs = millis() + durationMs;
}

bool pumpsBusy() {
  if (pumpRunning) return true;
  return (int32_t)(millis() - lockoutUntilMs) < 0;
}

/**
 * Nutrisi belum diaduk / baru saja diinjeksi -> tahan dosing otomatis.
 */
bool mixingActive() {
  // Penahanan dari server berlaku sampai petugas menekan "Pengadukan Selesai".
  if (mixingRequiredServer) return true;
  if (mixingUntilMs == 0) return false;
  return (int32_t)(millis() - mixingUntilMs) < 0;
}

// Prototipe agar urutan definisi tidak masalah saat dikompilasi.
int hhmmToMinutes(const String &value);
void pollConfig();
void sendReading();
void serviceManualDose();
void maybeAutoDose();
void maybeScheduledDose();
void servicePumpStop();
void serviceSerial();
void updateDisplay();

// ==================== HTTP helper ====================
bool beginRequest(HTTPClient &http, const char *path) {
  if (WiFi.status() != WL_CONNECTED) return false;
  if (!http.begin(netClient, String(SERVER_BASE_URL) + path)) return false;
  http.setConnectTimeout(5000);
  http.setTimeout(5000);
  http.addHeader("Accept", "application/json");
  http.addHeader("X-API-KEY", API_KEY);
  return true;
}

// ==================== Kirim data sensor ====================
void sendReading() {
  if (WiFi.status() != WL_CONNECTED) {
    apiOnline = false;
    return;
  }

  HTTPClient http;
  if (!beginRequest(http, "/api/sensor/store")) return;

  http.addHeader("Content-Type", "application/json");

  JsonDocument doc;
  doc["type"] = "hidroponik";
  doc["tds_ppm"] = tdsValue;
  doc["ph_air"] = phValue;
  doc["dosing_a_aktif"] = pumpAOn;
  doc["dosing_b_aktif"] = pumpBOn;

  String body;
  serializeJson(doc, body);

  const int code = http.POST(body);
  apiOnline = (code >= 200 && code < 300);

  if (!apiOnline) {
    Serial.printf("[API POST] gagal HTTP %d: %s\n", code, http.getString().c_str());
  }
  http.end();
}

// ==================== Lapor hasil dosing ====================
// Laporan ini yang membuat web menampilkan "Menunggu diaduk" pada tandon.
void reportDosing(long commandId, const char *pump, const char *source,
                  int seconds, float ppmBefore, float ppmAfter) {
  if (WiFi.status() != WL_CONNECTED) return;

  HTTPClient http;
  if (!beginRequest(http, "/api/dosing/log")) return;

  http.addHeader("Content-Type", "application/json");

  JsonDocument doc;
  doc["media"] = "hidroponik";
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

// ==================== Sampling sensor ====================
uint16_t readAverage(uint8_t pin, uint8_t samples = 16) {
  uint32_t sum = 0;
  for (uint8_t i = 0; i < samples; i++) {
    sum += analogRead(pin);
    delay(3);
  }
  return (uint16_t)(sum / samples);
}

float adcToVolt(uint16_t raw) {
  return raw * 3.3f / 4095.0f;
}

float computePh(uint16_t raw) {
  const float v = adcToVolt(raw);
  float ph = 4.01f + (v - PH_VOLT_AT_4_01) * (6.86f - 4.01f) / (PH_VOLT_AT_6_86 - PH_VOLT_AT_4_01);
  if (ph < 0.0f) ph = 0.0f;
  if (ph > 14.0f) ph = 14.0f;
  return ph;
}

float computeTds(uint16_t raw) {
  const float v = adcToVolt(raw);
  float tds = (133.42f * v * v * v - 255.86f * v * v + 857.39f * v) * 0.5f;
  tds *= TDS_K;
  return tds < 0.0f ? 0.0f : tds;
}

void bacaSensor() {
  phRaw = readAverage(PIN_PH);
  tdsRaw = readAverage(PIN_TDS);
  phValue = computePh(phRaw);
  tdsValue = computeTds(tdsRaw);
  tdsValid = (tdsRaw > 5 && tdsRaw < 4090);
}

// ==================== Penutup pulsa & laporan dosing ====================
void servicePumpStop() {
  if (!pumpRunning) return;
  if ((int32_t)(millis() - pumpStopMs) < 0) return;

  const bool wasA = pumpAOn;
  const bool wasB = pumpBOn;

  stopPumps(true);   // relay OFF dulu, baru laporan HTTP

  if (doseActive) {
    const char *pumpLabel = (wasA && wasB) ? "AB" : (wasA ? "A" : "B");

    Serial.printf("[DOSING] OFF %s (%s)\n", pumpLabel, doseSource.c_str());
    reportDosing(doseCommandId, pumpLabel, doseSource.c_str(), doseSeconds, dosePpmBefore, tdsValue);

    // Tahan dosing otomatis sebentar (cadangan saat offline). Saat online,
    // penahanan sebenarnya mengikuti tombol "Pengadukan Selesai" di web.
    mixingUntilMs = millis() + MIXING_DELAY_MS;

    if (doseSource == "auto") nextAutoDoseMs = millis() + AUTO_COOLDOWN_MS;

    doseActive = false;
    doseCommandId = -1;
    doseSource = "manual";
    doseSeconds = 0;
    dosePpmBefore = 0.0f;
  }

  immediateSend = true;   // relay sudah OFF, aman kirim data
}

void startDose(bool a, bool b, int seconds, long commandId, const char *source) {
  doseActive = true;
  doseCommandId = commandId;
  doseSource = source;
  doseSeconds = seconds;
  dosePpmBefore = tdsValue;

  startPumps(a, b, (uint32_t)seconds * 1000UL);

  Serial.printf("[DOSING] ON %s %d dtk (%s)\n", (a && b) ? "A+B" : (a ? "A" : "B"), seconds, source);
  // Jangan kirim data di sini: HTTPS blocking bisa membuat relay telat mati.
  immediateSend = true;
}

// ==================== Eksekusi perintah manual dari web ====================
void serviceManualDose() {
  if (!hasPendingDose) return;
  if (pumpsBusy() || doseActive) return;

  if (!deviceRunning) {
    hasPendingDose = false;
    Serial.println("[DOSING] perintah dibatalkan: alat sedang dihentikan dari web");
    return;
  }

  hasPendingDose = false;

  const bool a = pendingDosePump.indexOf('A') >= 0;
  const bool b = pendingDosePump.indexOf('B') >= 0;

  startDose(a, b, pendingDoseSeconds, pendingDoseId, "manual");
}

// ==================== Dosing otomatis (closed-loop TDS) ====================
void maybeAutoDose() {
  if (deviceMode != "auto" || !deviceRunning) return;
  if (pumpsBusy() || doseActive) return;
  if (mixingActive()) return;   // nutrisi belum diaduk -> jangan suntik lagi
  if ((int32_t)(millis() - nextAutoDoseMs) < 0) return;
  if (!tdsValid || tdsValue < AUTO_MIN_TDS) return;

  const int lowThreshold = setpointPpm - hysteresisPpm;
  if (tdsValue >= (float)lowThreshold) return;

  Serial.printf("[DOSING] AUTO: TDS %.0f < %d -> injeksi %d dtk\n", tdsValue, lowThreshold, doseDurationSeconds);
  startDose(true, true, doseDurationSeconds, -1, "auto");
}

// ==================== Jadwal dosing AB mix ====================
bool dalamJendelaJadwal(int hhmmNow) {
  const int start = hhmmToMinutes(scheduleStart);
  const int end = hhmmToMinutes(scheduleEnd);

  // Jendela kosong = berlaku 24 jam.
  if (start < 0 || end < 0) return true;

  if (start <= end) return hhmmNow >= start && hhmmNow < end;
  return hhmmNow >= start || hhmmNow < end;   // melewati tengah malam
}

bool jadwalTimesCocok(const struct tm &parts) {
  if (scheduleTimesJson.indexOf(':') < 0) return false;

  char hhmm[6];
  snprintf(hhmm, sizeof(hhmm), "%02d:%02d", parts.tm_hour, parts.tm_min);
  if (scheduleTimesJson.indexOf(String("\"") + hhmm + "\"") < 0) return false;

  // Satu jam hanya boleh memicu sekali per hari.
  char key[24];
  snprintf(key, sizeof(key), "%04d%02d%02d%s", parts.tm_year + 1900, parts.tm_mon + 1, parts.tm_mday, hhmm);
  if (lastTimeKey == key) return false;

  lastTimeKey = key;
  return true;
}

void maybeScheduledDose() {
  if (!scheduleEnabled) return;
  if (deviceMode != "auto" || !deviceRunning) return;
  if (pumpsBusy() || doseActive) return;
  if (mixingActive()) return;

  struct tm parts;
  breakDownLocal(nowEpochLocal(), parts);
  const int hhmmNow = parts.tm_hour * 60 + parts.tm_min;

  if (!dalamJendelaJadwal(hhmmNow)) return;

  if (scheduleType == "times") {
    if (!clockReady()) return;   // butuh jam dinding yang benar
    if (jadwalTimesCocok(parts)) {
      Serial.println("[DOSING] jadwal jam cocok");
      startDose(true, true, scheduleDurationSec, -1, "auto");
    }
    return;
  }

  const uint32_t intervalDetik = (uint32_t)scheduleIntervalMinutes * 60UL;
  if (intervalDetik == 0) return;

  if (lastScheduleEpoch == 0) {
    lastScheduleEpoch = nowEpochLocal();   // baseline saat jadwal baru dinyalakan
    return;
  }

  if ((uint32_t)(nowEpochLocal() - lastScheduleEpoch) >= intervalDetik) {
    lastScheduleEpoch = nowEpochLocal();
    Serial.println("[DOSING] jadwal interval jatuh tempo");
    startDose(true, true, scheduleDurationSec, -1, "auto");
  }
}

int hhmmToMinutes(const String &value) {
  if (value.length() != 5 || value.charAt(2) != ':') return -1;

  const int h = value.substring(0, 2).toInt();
  const int m = value.substring(3, 5).toInt();
  if (h < 0 || h > 23 || m < 0 || m > 59) return -1;

  return h * 60 + m;
}

void bacaInt(JsonVariant data, const char *key, int &target) {
  if (!data[key].isNull()) target = data[key].as<int>();
}

void terapkanKonfigurasi(JsonVariant data) {
  if (!data["mode"].isNull()) deviceMode = data["mode"].as<String>();
  if (!data["is_running"].isNull()) deviceRunning = data["is_running"].as<bool>();

  bacaInt(data, "setpoint_ppm", setpointPpm);
  bacaInt(data, "hysteresis_ppm", hysteresisPpm);
  bacaInt(data, "dose_duration_seconds", doseDurationSeconds);

  if (doseDurationSeconds < 1) doseDurationSeconds = 1;
  if (doseDurationSeconds > (int)PUMP_WEB_MAX_S) doseDurationSeconds = (int)PUMP_WEB_MAX_S;
  if (setpointPpm < 100) setpointPpm = 100;
  if (hysteresisPpm < 0) hysteresisPpm = 0;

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
      scheduleTimesJson = times;
    } else {
      scheduleTimesJson = "[]";
    }
  }

  if (scheduleDurationSec < 1) scheduleDurationSec = 1;
  if (scheduleDurationSec > (int)PUMP_WEB_MAX_S) scheduleDurationSec = (int)PUMP_WEB_MAX_S;

  // Status pengadukan manual dari server.
  JsonVariant aduk = data["mixing"];
  if (!aduk.isNull() && !aduk["required"].isNull()) {
    const bool baru = aduk["required"].as<bool>();
    if (baru != mixingRequiredServer) {
      Serial.printf("[MIXING] pengadukan manual: %s\n",
                    baru ? "DITAHAN (aduk lalu konfirmasi di web)" : "selesai, alat jalan lagi");
    }
    mixingRequiredServer = baru;
  }

  // Perintah dosing manual dari web: disimpan dulu, dieksekusi saat pompa bebas.
  JsonVariant perintah = data["command"];
  if (!perintah.isNull()) {
    const int seconds = perintah["duration_seconds"] | 0;
    const String pump = perintah["pump"].as<String>();

    if (seconds >= 1 && (pump == "A" || pump == "B" || pump == "AB")) {
      pendingDoseId = perintah["id"] | -1;
      pendingDosePump = pump;
      pendingDoseSeconds = seconds > (int)PUMP_WEB_MAX_S ? (int)PUMP_WEB_MAX_S : seconds;
      hasPendingDose = true;

      Serial.printf("[DOSING] perintah web #%ld diterima: %s %d dtk\n",
                    pendingDoseId, pendingDosePump.c_str(), pendingDoseSeconds);
    } else {
      Serial.println("[DOSING] perintah web tidak valid, diabaikan");
    }
  }
}

void pollConfig() {
  if (WiFi.status() != WL_CONNECTED) return;

  HTTPClient http;
  if (!beginRequest(http, "/api/hydroponic/config")) return;

  const int code = http.GET();
  apiOnline = (code >= 200 && code < 300);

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

// ==================== Perintah Serial (uji hardware) ====================
// A500  -> pompa A 500 ms      B500 -> pompa B 500 ms     AB800 -> A+B 800 ms
// T     -> sinkron jam NTP     TR   -> cetak jam sekarang
// I     -> pindai bus I2C      S    -> cetak status
char serialBuf[20];
uint8_t serialLen = 0;

void handleSerialCommand(String cmd) {
  cmd.trim();
  if (cmd.length() == 0) return;

  const char first = cmd.charAt(0);

  if (first == 'A' || first == 'B') {
    if (pumpsBusy()) {
      Serial.println("[UJI] pompa sibuk/lockout, perintah diabaikan");
      return;
    }

    bool a = false;
    bool b = false;
    const char *digits = nullptr;

    if (cmd.startsWith("AB")) {
      a = true;
      b = true;
      digits = cmd.c_str() + 2;
    } else if (first == 'A') {
      a = true;
      digits = cmd.c_str() + 1;
    } else {
      b = true;
      digits = cmd.c_str() + 1;
    }

    unsigned long duration = strtoul(digits, nullptr, 10);
    if (duration == 0) {
      Serial.println("[UJI] format: A500 / B500 / AB800");
      return;
    }
    if (duration > PUMP_SERIAL_MAX_MS) duration = PUMP_SERIAL_MAX_MS;

    // Uji hardware: tanpa laporan dosing ke server, tanpa menandai pengadukan.
    startPumps(a, b, duration);
    doseActive = false;
    Serial.printf("[UJI] pompa A=%d B=%d %lu ms\n", a ? 1 : 0, b ? 1 : 0, duration);
    immediateSend = true;
    return;
  }

  if (cmd == "T") {
    Serial.println("[NTP] menyinkronkan jam...");
    syncTime();
    return;
  }

  if (cmd == "TR") {
    printClock();
    return;
  }

  if (cmd == "I") {
    scanI2c();
    return;
  }

  if (cmd == "S") {
    Serial.printf("[STATUS] WiFi=%s API=%s RTC=%s LCD=%s jam=%s mode=%s run=%d pH=%.2f TDS=%.0f setpoint=%d histeresis=%d pompa=%s%s%s\n",
                  WiFi.status() == WL_CONNECTED ? "OK" : "OFF",
                  apiOnline ? "OK" : "OFF",
                  rtcOk ? "OK" : "ERR",
                  lcdOk ? "OK" : "ERR",
                  clockReady() ? "OK" : "-",
                  deviceMode.c_str(), deviceRunning ? 1 : 0,
                  phValue, tdsValue, setpointPpm, hysteresisPpm,
                  pumpAOn ? "A" : "", pumpBOn ? "B" : "",
                  mixingActive() ? " TUNGGU-ADUK" : "");
    return;
  }

  Serial.println("[UJI] perintah: A500 | B500 | AB800 | T | TR | I | S");
}

void serviceSerial() {
  while (Serial.available()) {
    const char c = (char)Serial.read();
    if (c == '\r') continue;

    if (c == '\n') {
      serialBuf[serialLen] = '\0';
      handleSerialCommand(String(serialBuf));
      serialLen = 0;
      continue;
    }

    if (serialLen < sizeof(serialBuf) - 1) serialBuf[serialLen++] = c;
  }
}

// ==================== Tampilan LCD 20x4 ====================
void updateDisplay() {
  if (!lcdOk) return;

  char line[21];

  if (clockReady()) {
    struct tm parts;
    breakDownLocal(nowEpochLocal(), parts);
    snprintf(line, sizeof(line), "%02d/%02d/%04d %02d:%02d:%02d",
             parts.tm_mday, parts.tm_mon + 1, parts.tm_year + 1900,
             parts.tm_hour, parts.tm_min, parts.tm_sec);
  } else {
    snprintf(line, sizeof(line), "JAM BELUM TERSEDIA");
  }
  showLine(0, line);

  snprintf(line, sizeof(line), "pH:%.2f TDS:%.0f", phValue, tdsValue);
  showLine(1, line);

  if (deviceMode == "auto") {
    snprintf(line, sizeof(line), "AUTO %d/%d%s", (int)tdsValue, setpointPpm, deviceRunning ? "" : " OFF");
  } else {
    snprintf(line, sizeof(line), "MANUAL%s", deviceRunning ? " ON" : " OFF");
  }
  showLine(2, line);

  if (pumpAOn && pumpBOn) {
    showLine(3, "Dosing A+B...");
  } else if (pumpAOn) {
    showLine(3, "Dosing A...");
  } else if (pumpBOn) {
    showLine(3, "Dosing B...");
  } else if (mixingActive()) {
    showLine(3, "ADUK TANDON!");
  } else if (!clockReady()) {
    showLine(3, "Cek RTC/I2C (I)");
  } else {
    showLine(3, apiOnline ? "Web: terhubung" : "Web: offline");
  }
}

// ==================== WiFi ====================
void ensureWifi() {
#if !WIFI_ENABLED
  return;
#endif

  if (WiFi.status() == WL_CONNECTED) return;

  const uint32_t nowMs = millis();
  if (nowMs - lastWifiAttemptMs < WIFI_RETRY_MS) return;

  lastWifiAttemptMs = nowMs;
  WiFi.disconnect();
  WiFi.mode(WIFI_STA);
  WiFi.setTxPower(WIFI_TX_POWER);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
}

void connectWifiBlocking(uint32_t timeoutMs = 15000) {
#if !WIFI_ENABLED
  Serial.println("[WiFi] DINONAKTIFKAN di firmware (WIFI_ENABLED 0) - mode uji daya.");
  Serial.println("[WiFi] Relay & sensor tetap bisa dipakai lewat Serial: A500 | B500 | R");
  return;
#endif

  WiFi.mode(WIFI_STA);
  // Turunkan daya pancar lebih dulu: lonjakan arus saat radio aktif adalah
  // penyebab umum BROWNOUT tepat di tahap ini.
  WiFi.setTxPower(WIFI_TX_POWER);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);

  const uint32_t start = millis();
  while (WiFi.status() != WL_CONNECTED && millis() - start < timeoutMs) {
    delay(300);
    Serial.print('.');
  }
  Serial.println();

  if (WiFi.status() == WL_CONNECTED) {
    Serial.print("[WiFi] OK, IP: ");
    Serial.println(WiFi.localIP());
  } else {
    Serial.println("[WiFi] gagal. Pompa hanya bisa diuji dari Serial (A500/B500).");
  }
}

// ==================== Setup ====================
/**
 * Nama penyebab reset terakhir. Penting: kalau "BROWNOUT" berarti daya kurang,
 * kalau "panic" berarti ada bug/exception, kalau "software reset" berarti
 * kode sendiri (atau watchdog) yang me-restart.
 */
static const char *resetReasonText(esp_reset_reason_t reason) {
  switch (reason) {
    case ESP_RST_POWERON: return "power-on (colok USB / tombol EN)";
    case ESP_RST_EXT: return "reset dari pin EN eksternal";
    case ESP_RST_SW: return "software reset (esp_restart/abort)";
    case ESP_RST_PANIC: return "panic / exception";
    case ESP_RST_INT_WDT: return "interrupt watchdog";
    case ESP_RST_TASK_WDT: return "task watchdog";
    case ESP_RST_WDT: return "watchdog lain";
    case ESP_RST_BROWNOUT: return "BROWNOUT: tegangan turun";
    case ESP_RST_DEEPSLEEP: return "bangun dari deep sleep";
    default: return "tidak diketahui";
  }
}

void setup() {
  Serial.begin(115200);
  delay(200);

  Serial.println();
  Serial.printf("[BOOT] reset sebelumnya: %s (%d)\n",
                resetReasonText(esp_reset_reason()), (int)esp_reset_reason());

#if WIFI_ENABLED
  Serial.printf("[BOOT] WiFi AKTIF, daya pancar %d dBm (default 78)\n", (int)WIFI_TX_POWER);
#else
  Serial.println("[BOOT] WiFi NONAKTIF - mode uji daya (WIFI_ENABLED 0)");
#endif

  Serial.println("[BOOT] 1/7 pin & relay");
  analogReadResolution(12);
  analogSetAttenuation(ADC_11db);

  pinMode(PIN_PH, INPUT);
  pinMode(PIN_TDS, INPUT);

  // Relay dikunci OFF lebih dulu sebelum pin menjadi OUTPUT.
  setPumpPin(PIN_PUMP_A, false);
  setPumpPin(PIN_PUMP_B, false);
  pinMode(PIN_PUMP_A, OUTPUT);
  pinMode(PIN_PUMP_B, OUTPUT);
  stopPumps(false);

  Serial.println("[BOOT] 2/7 I2C");
  Wire.begin(PIN_SDA, PIN_SCL);
  Wire.setClock(100000);

  Serial.println("[BOOT] 3/7 scan I2C");
  scanI2c();   // diagnostik: DS3231 harus muncul di 0x68

  Serial.println("[BOOT] 4/7 RTC");
  rtcOk = rtc.begin();
  if (!rtcOk) {
    Serial.println("[RTC] DS3231 tidak terdeteksi. Cek VCC 3.3V, SDA=21, SCL=22, pull-up 4.7k.");
    Serial.println("[RTC] Alat tetap jalan: jam diambil dari NTP selama WiFi tersambung.");
  } else if (rtc.lostPower()) {
    Serial.println("[RTC] kehilangan daya, jam akan diisi dari NTP.");
  }

  Serial.println("[BOOT] 5/7 LCD");
  const uint8_t lcdAddress = findLcdAddress();
  if (lcdAddress != 0) {
    lcd = new LiquidCrystal_I2C(lcdAddress, 20, 4);
    lcd->init();
    lcd->backlight();
    lcdOk = true;
    showLine(0, "HortiSync DFT");
    Serial.printf("[LCD] 20x4 ditemukan di 0x%02X\n", lcdAddress);
  } else {
    Serial.println("[LCD] tidak ditemukan (0x27/0x3F). Layar dilewati.");
  }

  Serial.println("[BOOT] 6/7 WiFi");
  connectWifiBlocking();
  Serial.println("[BOOT] 6/7 selesai connectWifiBlocking");

  netClient.setInsecure();   // uji cepat; pasang root CA bila ingin verifikasi penuh

  Serial.println("[BOOT] 7/7 NTP & sensor");
  syncTime();
  bacaSensor();

  lastScheduleEpoch = nowEpochLocal();

  Serial.printf("[BOOT] RTC:%s LCD:%s WiFi:%s\n",
                rtcOk ? "OK" : "ERR", lcdOk ? "OK" : "ERR",
                WiFi.status() == WL_CONNECTED ? "OK" : "ERR");
  Serial.println("[BOOT] Perintah Serial: A500 | B500 | AB800 | T | TR | I | S");

  updateDisplay();
}

// ==================== Loop ====================
void loop() {
  serviceSerial();
  servicePumpStop();
  ensureWifi();

  const uint32_t nowMs = millis();

  // 1) Sampling sensor tiap detik.
  if (nowMs - lastSampleMs >= SAMPLE_INTERVAL_MS) {
    lastSampleMs = nowMs;
    bacaSensor();
  }

  // 2) Ambil konfigurasi + perintah manual dari web.
  //    Ditahan selama pompa menyala: request HTTPS blocking bisa membuat relay
  //    telat ditutup. Penutupan relay selalu didahulukan.
  if (!pumpRunning && nowMs - lastConfigMs >= CONFIG_POLL_MS) {
    lastConfigMs = nowMs;
    pollConfig();
  }

  // 3) Aktuasi: perintah manual, closed-loop TDS, lalu jadwal AB mix.
  serviceManualDose();
  maybeAutoDose();
  maybeScheduledDose();

  // 4) Kirim data ke dashboard (tidak pernah saat pulsa pompa berjalan).
  if (!pumpRunning && (immediateSend || nowMs - lastSendMs >= SEND_INTERVAL_MS)) {
    lastSendMs = nowMs;
    immediateSend = false;
    sendReading();
  }

  // 5) Sinkron jam: sekali di awal, tiap 24 jam, atau ulangi bila jam belum ada.
  if (WiFi.status() == WL_CONNECTED) {
    const bool retry = (uint32_t)(nowMs - lastNtpAttemptMs) >= NTP_RETRY_MS;
    const bool needFirstSync = (lastNtpSyncMs == 0) && retry;
    const bool resync = (lastNtpSyncMs != 0) && ((uint32_t)(nowMs - lastNtpSyncMs) >= NTP_RESYNC_MS);
    const bool clockMissing = !clockReady() && retry;

    if (needFirstSync || resync || clockMissing) {
      syncTime();   // sudah dibatasi: paling sering sekali per menit
    }
  }

  // 6) Layar + ringkasan Serial tiap detik.
  if (nowMs - lastDisplayMs >= 1000) {
    lastDisplayMs = nowMs;
    updateDisplay();

    struct tm parts;
    breakDownLocal(nowEpochLocal(), parts);
    Serial.printf("[STATUS] %02d:%02d:%02d mode=%s run=%d pH=%.2f TDS=%.0f setpoint=%d pompa=%s%s%s\n",
                  parts.tm_hour, parts.tm_min, parts.tm_sec,
                  deviceMode.c_str(), deviceRunning ? 1 : 0,
                  phValue, tdsValue, setpointPpm,
                  pumpAOn ? "A" : "", pumpBOn ? "B" : "",
                  mixingActive() ? " TUNGGU-ADUK" : "");
  }

  delay(5);   // jeda kecil; bukan delay panjang
}


