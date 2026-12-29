/**
 * BRMP Horti - Firmware Media Hidroponik (ESP32 DevKit V1, DFT)
 *
 * Rangkaian : 2x relay dosing A/B -> tandon, pH probe di pipa DFT,
 *             TDS probe di tandon, LCD 16x2 I2C, RTC DS3231.
 * Data      : GET  /api/hydroponic/config   (mode, setpoint, jadwal, mixing, perintah)
 *             POST /api/sensor/store        (type=hidroponik, tds_ppm, ph_air, dosing_*)
 *             POST /api/dosing/log          (laporan injeksi -> "menunggu diaduk")
 *
 * Pompa non-blocking: tidak ada HTTP selama relay menyala, jadi relay selalu
 * ditutup tepat waktu walau WiFi lambat. pH & TDS wajib ADC1 (32-39) karena
 * ADC2 mati saat WiFi aktif.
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

// ---- WiFi & server
static const char *WIFI_SSID = "GH-HORTI", *WIFI_PASSWORD = "BrmpH0rt1";
static const char *API_KEY = "brmp_horti_super_secret_key_2026";
static const char *SERVER_BASE_URL = "https://horti-sync.vercel.app";

// ---- Pin
constexpr uint8_t PIN_PH = 32, PIN_TDS = 35;            // wajib ADC1
constexpr uint8_t PIN_PUMP_A = 25, PIN_PUMP_B = 33;     // dipindah dari 26/27: jalur GPIO26/27 tidak menggerakkan relay
constexpr uint8_t PIN_SDA = 21, PIN_SCL = 22;
#define RELAY_ACTIVE_LOW 1                              // 0 bila relay active-HIGH
#define RELAY_SELFTEST 0                                // 0 = normal. 1 = uji relay A lalu B 1,5 dtk saat boot (hanya untuk cek klik; bisa memicu brownout bila daya lemah)

// ---- Waktu proses
constexpr uint32_t SAMPLE_INTERVAL_MS = 1000, SEND_INTERVAL_MS = 10000, CONFIG_POLL_MS = 5000;
constexpr uint32_t PUMP_LOCKOUT_MS = 5000, PUMP_SERIAL_MAX_MS = 2000, PUMP_WEB_MAX_S = 10;
constexpr uint32_t WIFI_RETRY_MS = 5000, AUTO_COOLDOWN_MS = 60000, MIXING_DELAY_MS = 90000;
constexpr float AUTO_MIN_TDS = 50.0f;                   // di bawah ini probe dianggap rusak

// ---- Kalibrasi: tegangan pin ADC saat probe di larutan buffer
constexpr float PH_VOLT_AT_4_01 = 3.05f, PH_VOLT_AT_6_86 = 2.50f;
constexpr float TDS_K = 1.00f;                          // koreksi vs TDS meter

// ---- Zona waktu (WIB)
constexpr long TZ_OFFSET_SECONDS = 7L * 3600L;
constexpr uint32_t NTP_RESYNC_MS = 86400000UL, NTP_RETRY_MS = 60000UL;

// ---- Penahan pengadukan dari server
// Server menahan maksimal 30 menit (MIXING_HOLD_MINUTES = 30). Alat harus
// memakai batas yang sama supaya tidak tertahan selamanya saat web tak terhubung.
constexpr uint32_t MIXING_SERVER_MAX_MS = 30UL * 60UL * 1000UL;

// ---- LCD: 16x2 sekarang. Ganti jadi 20/4 bila layar diganti 20x4.
constexpr uint8_t LCD_COLS = 16, LCD_ROWS = 2;

// ---- Objek & status
RTC_DS3231 rtc;
LiquidCrystal_I2C *lcd = nullptr;
WiFiClientSecure netClient;
bool rtcOk = false, lcdOk = false, apiOnline = false;
uint16_t phRaw = 0, tdsRaw = 0;
float phValue = 7.0f, tdsValue = 0.0f;
bool tdsValid = false;

// ---- Konfigurasi dari server
String deviceMode = "manual", scheduleType = "interval", scheduleStart, scheduleEnd;
String scheduleTimesJson = "[]", lastTimeKey;
bool deviceRunning = false, scheduleEnabled = false, mixingRequiredServer = false;
int setpointPpm = 1200, hysteresisPpm = 50, doseDurationSeconds = 3;
int scheduleIntervalMinutes = 60, scheduleDurationSec = 3;
uint32_t lastScheduleEpoch = 0, mixingUntilMs = 0, mixingRequiredSinceMs = 0;

// ---- Pompa (latch = "sempat nyala" sampai server menerima laporan)
bool pumpRunning = false, pumpAOn = false, pumpBOn = false, latchA = false, latchB = false;
uint32_t pumpStopMs = 0, lockoutUntilMs = 0, nextAutoDoseMs = 0;

// ---- Dosis berjalan & perintah web yang tertunda
bool doseActive = false, hasPendingDose = false;
long doseCommandId = -1, pendingDoseId = -1;
String doseSource = "manual", pendingDosePump = "AB";
int doseSeconds = 0, pendingDoseSeconds = 0;
float dosePpmBefore = 0.0f;

// ---- Timer loop
uint32_t lastSampleMs = 0, lastSendMs = 0, lastDisplayMs = 0, lastConfigMs = 0;
uint32_t lastWifiAttemptMs = 0, lastNtpSyncMs = 0, lastNtpAttemptMs = 0;
bool immediateSend = false;
// ==================== I2C & LCD ====================
void scanI2c() {
  Serial.println("[I2C] memindai SDA=21 SCL=22 ...");
  uint8_t found = 0;
  for (uint8_t a = 1; a < 127; ++a) {
    Wire.beginTransmission(a);
    if (Wire.endTransmission() != 0) continue;
    const bool lcdAddr = (a >= 0x20 && a <= 0x27) || (a >= 0x38 && a <= 0x3F);
    Serial.printf("[I2C] 0x%02X%s\n", a, a == 0x68 ? "  <-- DS3231" : (lcdAddr ? "  <-- LCD" : ""));
    ++found;
  }
  if (!found) Serial.println("[I2C] kosong. Cek daya, SDA/SCL, pull-up.");
}

uint8_t findLcdAddress() {
  for (uint8_t a = 0x20; a < 0x40; ++a) {
    if (a > 0x27 && a < 0x38) continue;
    Wire.beginTransmission(a);
    if (Wire.endTransmission() == 0) return a;
  }
  return 0;
}

/** Tulis 1 baris, dipotong tepat LCD_COLS kolom agar tidak tumpah ke baris lain. */
void showLine(uint8_t row, const char *text) {
  if (!lcdOk || row >= LCD_ROWS) return;
  char buf[LCD_COLS + 1];
  snprintf(buf, sizeof(buf), "%-*.*s", LCD_COLS, LCD_COLS, text);
  lcd->setCursor(0, row);
  lcd->print(buf);
}

// ==================== Jam: RTC -> NTP -> uptime ====================
uint32_t nowEpochLocal() {
  if (rtcOk) return (uint32_t)rtc.now().unixtime();
  const time_t utc = time(nullptr);
  return utc > 1600000000 ? (uint32_t)utc + (uint32_t)TZ_OFFSET_SECONDS : millis() / 1000UL;
}

bool clockReady() { return rtcOk || time(nullptr) > 1600000000; }

void breakDownLocal(uint32_t epochLocal, struct tm &out) {
  time_t t = (time_t)epochLocal;
  gmtime_r(&t, &out);                       // epoch sudah waktu lokal
}

void printClock() {
  if (!clockReady()) { Serial.println("[JAM] belum tersedia (RTC tidak ada, NTP belum sinkron)"); return; }
  struct tm p;
  breakDownLocal(nowEpochLocal(), p);
  Serial.printf("[JAM] %04d-%02d-%02d %02d:%02d:%02d WIB (%s)\n",
                p.tm_year + 1900, p.tm_mon + 1, p.tm_mday, p.tm_hour, p.tm_min, p.tm_sec,
                rtcOk ? "RTC DS3231" : "NTP");
}

bool syncTime() {
  if (WiFi.status() != WL_CONNECTED) return false;
  lastNtpAttemptMs = millis();
  configTime(TZ_OFFSET_SECONDS, 0, "pool.ntp.org", "time.google.com");
  struct tm t;
  if (!getLocalTime(&t, 10000)) { Serial.println("[NTP] gagal (DNS/internet?)."); return false; }
  if (rtcOk) rtc.adjust(DateTime(t.tm_year + 1900, t.tm_mon + 1, t.tm_mday, t.tm_hour, t.tm_min, t.tm_sec));
  lastNtpSyncMs = millis();
  Serial.printf("[NTP] tersinkron %02d:%02d:%02d (RTC: %s)\n", t.tm_hour, t.tm_min, t.tm_sec,
                rtcOk ? "diperbarui" : "tidak ada, pakai NTP");
  return true;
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
  pumpRunning = pumpAOn = pumpBOn = false;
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

bool pumpsBusy() { return pumpRunning || (int32_t)(millis() - lockoutUntilMs) < 0; }

#if RELAY_SELFTEST
/**
 * Uji relay tanpa Serial Monitor (catu daya stopkontak, bukan laptop).
 * Urutan: relay A ON 1,5 dtk -> OFF -> relay B ON 1,5 dtk -> OFF.
 * SELAMAT: lepaskan dulu kabel pompa dari kontak relay (COM/NO) supaya tidak ada
 * cairan yang terinjeksi, lalu colok-lepas daya untuk mengulang tes.
 */
void relaySelfTest() {
  char buf[17];
  for (uint8_t i = 0; i < 2; i++) {
    const uint8_t pin = i ? PIN_PUMP_B : PIN_PUMP_A;
    snprintf(buf, sizeof(buf), "TES RELAY %c: ON", i ? 'B' : 'A');
    showLine(0, buf);
    showLine(1, "dengar klik?");
    setPumpPin(pin, true);
    delay(1500);
    setPumpPin(pin, false);
    snprintf(buf, sizeof(buf), "TES RELAY %c: OFF", i ? 'B' : 'A');
    showLine(0, buf);
    delay(700);
  }
  showLine(0, "Tes relay selesai");
  delay(900);
}
#endif

/** Nutrisi belum diaduk / baru diinjeksi -> tahan dosing otomatis. */
bool mixingActive() {
  if (mixingRequiredServer) return true;
  return mixingUntilMs != 0 && (int32_t)(millis() - mixingUntilMs) < 0;
}

/**
 * Penahan dari server ikut kedaluwarsa sendiri setelah 30 menit (sama dengan
 * MIXING_HOLD_MINUTES di web). Tanpa ini, alat yang sedang offline akan
 * menampilkan "ADUK TANDON!" selamanya walau tombol "Pengadukan Selesai"
 * sudah ditekan di web.
 */
void expireServerMixingHold() {
  if (!mixingRequiredServer || mixingRequiredSinceMs == 0) return;
  if ((uint32_t)(millis() - mixingRequiredSinceMs) < MIXING_SERVER_MAX_MS) return;

  mixingRequiredServer = false;
  mixingRequiredSinceMs = 0;
  Serial.println("[MIXING] batas 30 menit lewat tanpa konfirmasi web -> aktuasi jalan lagi");
}

// ==================== HTTP ====================
bool beginRequest(HTTPClient &http, const char *path) {
  if (WiFi.status() != WL_CONNECTED) return false;
  if (!http.begin(netClient, String(SERVER_BASE_URL) + path)) return false;
  http.setConnectTimeout(5000);
  http.setTimeout(5000);
  http.addHeader("Accept", "application/json");
  http.addHeader("X-API-KEY", API_KEY);
  return true;
}

/** POST JSON. Hasil < 0 = gagal koneksi, selain itu kode HTTP. */
int postJson(const char *path, const String &body) {
  HTTPClient http;
  if (!beginRequest(http, path)) return -1;
  http.addHeader("Content-Type", "application/json");
  const int code = http.POST(body);
  if (code < 200 || code >= 300) Serial.printf("[API] POST %s -> HTTP %d\n", path, code);
  http.end();
  return code;
}

void sendReading() {
  if (WiFi.status() != WL_CONNECTED) { apiOnline = false; return; }
  JsonDocument doc;
  doc["type"] = "hidroponik";
  doc["tds_ppm"] = tdsValue;
  doc["ph_air"] = phValue;
  // Data dikirim setelah pompa mati, jadi status nyala dibawa latch.
  doc["dosing_a_aktif"] = pumpAOn || latchA;
  doc["dosing_b_aktif"] = pumpBOn || latchB;
  String body;
  serializeJson(doc, body);
  const int code = postJson("/api/sensor/store", body);
  apiOnline = (code >= 200 && code < 300);
  if (apiOnline) latchA = latchB = false;
}

/** Laporan injeksi; server menandai tandon "menunggu diaduk". */
void reportDosing(long id, const char *pump, const char *source, int sec, float before, float after) {
  JsonDocument doc;
  doc["media"] = "hidroponik";
  doc["pump"] = pump;
  doc["source"] = source;
  doc["duration_seconds"] = sec;
  doc["ppm_before"] = before;
  doc["ppm_after"] = after;
  if (id > 0) doc["command_id"] = id;
  String body;
  serializeJson(doc, body);
  Serial.printf("[DOSING] lapor %s %s %d dtk -> HTTP %d\n", source, pump, sec,
                postJson("/api/dosing/log", body));
}
// ==================== Sensor ====================
uint16_t readAverage(uint8_t pin, uint8_t samples = 16) {
  uint32_t sum = 0;
  for (uint8_t i = 0; i < samples; ++i) { sum += analogRead(pin); delay(3); }
  return (uint16_t)(sum / samples);
}

float adcVolt(uint16_t raw) { return raw * 3.3f / 4095.0f; }

float computePh(uint16_t raw) {
  const float v = adcVolt(raw);
  const float ph = 4.01f + (v - PH_VOLT_AT_4_01) * (6.86f - 4.01f) / (PH_VOLT_AT_6_86 - PH_VOLT_AT_4_01);
  return ph < 0.0f ? 0.0f : (ph > 14.0f ? 14.0f : ph);
}

float computeTds(uint16_t raw) {
  const float v = adcVolt(raw);
  const float tds = (133.42f * v * v * v - 255.86f * v * v + 857.39f * v) * 0.5f * TDS_K;
  return tds < 0.0f ? 0.0f : tds;
}

void bacaSensor() {
  phRaw = readAverage(PIN_PH);
  tdsRaw = readAverage(PIN_TDS);
  phValue = computePh(phRaw);
  tdsValue = computeTds(tdsRaw);
  tdsValid = (tdsRaw > 5 && tdsRaw < 4090);
}

// ==================== Dosing ====================
void servicePumpStop() {
  if (!pumpRunning || (int32_t)(millis() - pumpStopMs) < 0) return;

  const bool wasA = pumpAOn, wasB = pumpBOn;
  stopPumps(true);                                  // relay OFF dulu, baru laporkan

  if (doseActive) {
    const char *label = (wasA && wasB) ? "AB" : (wasA ? "A" : "B");
    Serial.printf("[DOSING] OFF %s (%s)\n", label, doseSource.c_str());
    reportDosing(doseCommandId, label, doseSource.c_str(), doseSeconds, dosePpmBefore, tdsValue);

    mixingUntilMs = millis() + MIXING_DELAY_MS;     // cadangan saat offline
    if (doseSource == "auto") nextAutoDoseMs = millis() + AUTO_COOLDOWN_MS;

    doseActive = false;
    doseCommandId = -1;
    doseSource = "manual";
    doseSeconds = 0;
    dosePpmBefore = 0.0f;
  }

  immediateSend = true;                             // relay sudah OFF, aman kirim
}

void startDose(bool a, bool b, int seconds, long commandId, const char *source) {
  latchA = latchA || a;                             // dashboard tetap melihat pulsa
  latchB = latchB || b;
  doseActive = true;
  doseCommandId = commandId;
  doseSource = source;
  doseSeconds = seconds;
  dosePpmBefore = tdsValue;
  startPumps(a, b, (uint32_t)seconds * 1000UL);
  Serial.printf("[DOSING] ON %s %d dtk (%s)\n", (a && b) ? "A+B" : (a ? "A" : "B"), seconds, source);
  immediateSend = true;
}

void serviceManualDose() {
  if (!hasPendingDose || pumpsBusy() || doseActive) return;
  hasPendingDose = false;
  if (!deviceRunning) { Serial.println("[DOSING] dibatalkan: alat dihentikan dari web"); return; }
  startDose(pendingDosePump.indexOf('A') >= 0, pendingDosePump.indexOf('B') >= 0,
            pendingDoseSeconds, pendingDoseId, "manual");
}

void maybeAutoDose() {
  if (deviceMode != "auto" || !deviceRunning) return;
  if (pumpsBusy() || doseActive || mixingActive()) return;
  if ((int32_t)(millis() - nextAutoDoseMs) < 0) return;
  if (!tdsValid || tdsValue < AUTO_MIN_TDS) return;

  const int lowThreshold = setpointPpm - hysteresisPpm;
  if (tdsValue >= (float)lowThreshold) return;

  Serial.printf("[DOSING] AUTO: TDS %.0f < %d -> %d dtk\n", tdsValue, lowThreshold, doseDurationSeconds);
  startDose(true, true, doseDurationSeconds, -1, "auto");
}
// ==================== Jadwal dosing AB mix ====================
int hhmmToMinutes(const String &value) {
  if (value.length() != 5 || value.charAt(2) != ':') return -1;
  const int h = value.substring(0, 2).toInt(), m = value.substring(3, 5).toInt();
  return (h < 0 || h > 23 || m < 0 || m > 59) ? -1 : h * 60 + m;
}

bool dalamJendelaJadwal(int now) {
  const int start = hhmmToMinutes(scheduleStart), end = hhmmToMinutes(scheduleEnd);
  if (start < 0 || end < 0) return true;           // kosong = berlaku 24 jam
  return start <= end ? (now >= start && now < end) : (now >= start || now < end);
}

bool jadwalTimesCocok(const struct tm &p) {
  if (scheduleTimesJson.indexOf(':') < 0) return false;

  char hhmm[6];
  snprintf(hhmm, sizeof(hhmm), "%02d:%02d", p.tm_hour, p.tm_min);
  if (scheduleTimesJson.indexOf(String("\"") + hhmm + "\"") < 0) return false;

  char key[24];
  snprintf(key, sizeof(key), "%04d%02d%02d%s", p.tm_year + 1900, p.tm_mon + 1, p.tm_mday, hhmm);
  if (lastTimeKey == key) return false;             // sekali per hari per jam
  lastTimeKey = key;
  return true;
}

void maybeScheduledDose() {
  if (!scheduleEnabled || deviceMode != "auto" || !deviceRunning) return;
  if (pumpsBusy() || doseActive || mixingActive()) return;

  struct tm p;
  breakDownLocal(nowEpochLocal(), p);
  if (!dalamJendelaJadwal(p.tm_hour * 60 + p.tm_min)) return;

  if (scheduleType == "times") {
    if (clockReady() && jadwalTimesCocok(p)) startDose(true, true, scheduleDurationSec, -1, "auto");
    return;
  }

  const uint32_t interval = (uint32_t)scheduleIntervalMinutes * 60UL;
  if (interval == 0) return;
  if (lastScheduleEpoch == 0) { lastScheduleEpoch = nowEpochLocal(); return; }
  if ((uint32_t)(nowEpochLocal() - lastScheduleEpoch) >= interval) {
    lastScheduleEpoch = nowEpochLocal();
    startDose(true, true, scheduleDurationSec, -1, "auto");
  }
}

// ==================== Konfigurasi dari web ====================
int bacaInt(JsonVariant d, const char *key, int current) {
  return d[key].isNull() ? current : d[key].as<int>();
}

void terapkanKonfigurasi(JsonVariant d) {
  if (!d["mode"].isNull()) deviceMode = d["mode"].as<String>();
  if (!d["is_running"].isNull()) deviceRunning = d["is_running"].as<bool>();

  setpointPpm = bacaInt(d, "setpoint_ppm", setpointPpm);
  hysteresisPpm = bacaInt(d, "hysteresis_ppm", hysteresisPpm);
  doseDurationSeconds = bacaInt(d, "dose_duration_seconds", doseDurationSeconds);
  if (doseDurationSeconds < 1) doseDurationSeconds = 1;
  if (doseDurationSeconds > (int)PUMP_WEB_MAX_S) doseDurationSeconds = (int)PUMP_WEB_MAX_S;
  if (setpointPpm < 100) setpointPpm = 100;
  if (hysteresisPpm < 0) hysteresisPpm = 0;

  JsonVariant s = d["schedule"];
  if (!s.isNull()) {
    if (!s["enabled"].isNull()) scheduleEnabled = s["enabled"].as<bool>();
    if (!s["type"].isNull()) scheduleType = s["type"].as<String>();
    scheduleIntervalMinutes = bacaInt(s, "interval_minutes", scheduleIntervalMinutes);
    scheduleDurationSec = bacaInt(s, "duration_seconds", scheduleDurationSec);
    scheduleStart = s["start_time"].isNull() ? String("") : s["start_time"].as<String>();
    scheduleEnd = s["end_time"].isNull() ? String("") : s["end_time"].as<String>();
    if (s["times"].is<JsonArray>()) serializeJson(s["times"], scheduleTimesJson);
    else scheduleTimesJson = "[]";
  }
  if (scheduleDurationSec < 1) scheduleDurationSec = 1;
  if (scheduleDurationSec > (int)PUMP_WEB_MAX_S) scheduleDurationSec = (int)PUMP_WEB_MAX_S;

  JsonVariant m = d["mixing"];
  if (!m.isNull() && !m["required"].isNull()) {
    const bool required = m["required"].as<bool>();
    if (required != mixingRequiredServer) {
      Serial.printf("[MIXING] pengadukan manual: %s\n", required ? "DITAHAN" : "selesai, jalan lagi");
      mixingRequiredSinceMs = required ? millis() : 0;
    } else if (required && mixingRequiredSinceMs == 0) {
      mixingRequiredSinceMs = millis();          // mulai hitung batas 30 menit
    }
    mixingRequiredServer = required;
  }

  JsonVariant c = d["command"];
  if (!c.isNull()) {
    const int seconds = c["duration_seconds"] | 0;
    const String pump = c["pump"].as<String>();
    if (seconds >= 1 && (pump == "A" || pump == "B" || pump == "AB")) {
      pendingDoseId = c["id"] | -1;
      pendingDosePump = pump;
      pendingDoseSeconds = seconds > (int)PUMP_WEB_MAX_S ? (int)PUMP_WEB_MAX_S : seconds;
      hasPendingDose = true;
      Serial.printf("[DOSING] perintah web #%ld: %s %d dtk\n", pendingDoseId, pump.c_str(), pendingDoseSeconds);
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
    JsonDocument doc;
    const DeserializationError err = deserializeJson(doc, http.getString());
    if (err) Serial.printf("[API GET] JSON tidak valid: %s\n", err.c_str());
    else if (!doc["data"].isNull()) terapkanKonfigurasi(doc["data"]);
  } else {
    Serial.printf("[API GET] gagal HTTP %d\n", code);
  }

  http.end();
}
// ==================== Perintah Serial (uji hardware) ====================
// A500 / B500 / AB800 -> uji relay (ms). T = sinkron NTP. TR = cetak jam.
// I = pindai I2C. S = cetak status.
char serialBuf[20];
uint8_t serialLen = 0;

void handleSerialCommand(String cmd) {
  cmd.trim();
  if (!cmd.length()) return;

  if (cmd == "T") { Serial.println("[NTP] sinkron..."); syncTime(); return; }
  if (cmd == "TR") { printClock(); return; }
  if (cmd == "I") { scanI2c(); return; }

  if (cmd == "V") {   // untuk kalibrasi: tegangan mentah di pin ADC
    Serial.printf("[VOLT] pH=%.3f V (raw %u)  TDS=%.3f V (raw %u)\n",
                  adcVolt(phRaw), phRaw, adcVolt(tdsRaw), tdsRaw);
    return;
  }

  if (cmd == "S") {
    Serial.printf("[STATUS] WiFi=%s API=%s RTC=%s LCD=%s jam=%s mode=%s run=%d pH=%.2f TDS=%.0f setpoint=%d histeresis=%d pompa=%s%s%s\n",
                  WiFi.status() == WL_CONNECTED ? "OK" : "OFF", apiOnline ? "OK" : "OFF",
                  rtcOk ? "OK" : "ERR", lcdOk ? "OK" : "ERR", clockReady() ? "OK" : "-",
                  deviceMode.c_str(), deviceRunning ? 1 : 0, phValue, tdsValue, setpointPpm, hysteresisPpm,
                  pumpAOn ? "A" : "", pumpBOn ? "B" : "", mixingActive() ? " TUNGGU-ADUK" : "");
    return;
  }

  const char first = cmd.charAt(0);
  if (first == 'A' || first == 'B') {
    if (pumpsBusy()) { Serial.println("[UJI] pompa sibuk/lockout, perintah diabaikan"); return; }

    const bool both = cmd.startsWith("AB");
    const bool a = (first == 'A');
    unsigned long ms = strtoul(cmd.c_str() + (both ? 2 : 1), nullptr, 10);
    if (!ms) { Serial.println("[UJI] format: A500 / B500 / AB800"); return; }
    if (ms > PUMP_SERIAL_MAX_MS) ms = PUMP_SERIAL_MAX_MS;

    startPumps(a || both, !a || both, ms);   // uji hardware: tanpa laporan dosing
    doseActive = false;
    Serial.printf("[UJI] pompa A=%d B=%d %lu ms\n", (a || both) ? 1 : 0, (!a || both) ? 1 : 0, ms);
    immediateSend = true;
    return;
  }

  Serial.println("[UJI] perintah: A500 | B500 | AB800 | V | T | TR | I | S");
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

// ==================== Tampilan LCD 16x2 ====================
// Baris 0: pH & TDS. Baris 1: kejadian penting didahulukan, lalu bergantian
// tiap 3 detik antara jam+mode dan status server.

/**
 * Baris pengadukan + sisa waktu penahan, misal "ADUK TANDON! 28m".
 * Angka membuat jelas bahwa penahan akan berakhir sendiri, bukan macet.
 */
const char *mixingStatusLine() {
  static char buf[LCD_COLS + 1];
  uint32_t leftMs = 0;
  if (mixingRequiredServer && mixingRequiredSinceMs != 0) {
    const uint32_t elapsed = (uint32_t)(millis() - mixingRequiredSinceMs);
    leftMs = elapsed < MIXING_SERVER_MAX_MS ? MIXING_SERVER_MAX_MS - elapsed : 0;
  } else if (mixingUntilMs != 0) {
    const int32_t diff = (int32_t)(mixingUntilMs - millis());
    leftMs = diff > 0 ? (uint32_t)diff : 0;
  }
  const unsigned long minutes = (unsigned long)((leftMs + 59999UL) / 60000UL);
  snprintf(buf, sizeof(buf), "ADUK TANDON! %lum", minutes);
  return buf;
}

void updateDisplay() {
  if (!lcdOk) return;

  char line[24];
  snprintf(line, sizeof(line), "pH%.2f TDS%.0f", phValue, tdsValue);
  showLine(0, line);

  if (pumpAOn && pumpBOn) {
    showLine(1, "Dosing A+B...");
  } else if (pumpAOn) {
    showLine(1, "Dosing A...");
  } else if (pumpBOn) {
    showLine(1, "Dosing B...");
  } else if (mixingActive()) {
    showLine(1, mixingStatusLine());
  } else if (!clockReady()) {
    showLine(1, "Cek RTC/I2C (I)");
  } else if ((millis() / 3000UL) % 2 == 0) {
    struct tm p;
    breakDownLocal(nowEpochLocal(), p);
    snprintf(line, sizeof(line), "%02d:%02d %s %s", p.tm_hour, p.tm_min,
             deviceMode == "auto" ? "AUTO" : "MAN", deviceRunning ? "ON" : "OFF");
    showLine(1, line);
  } else {
    showLine(1, apiOnline ? "Web: terhubung" : "Web: offline");
  }
}

// ==================== WiFi ====================
void ensureWifi() {
  if (WiFi.status() == WL_CONNECTED) return;
  if (millis() - lastWifiAttemptMs < WIFI_RETRY_MS) return;
  lastWifiAttemptMs = millis();
  WiFi.disconnect();
  WiFi.mode(WIFI_STA);
  WiFi.setTxPower(WIFI_POWER_8_5dBm);   // tetap ringan saat reconnect
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
}

void connectWifiBlocking(uint32_t timeoutMs = 15000) {
  WiFi.mode(WIFI_STA);
  // Anti-brownout: radio TX saat power-up menarik arus besar. Daya pancar
  // 8.5 dBm cukup untuk router satu ruangan dan jauh lebih ringan di 5V.
  WiFi.setTxPower(WIFI_POWER_8_5dBm);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  const uint32_t start = millis();
  while (WiFi.status() != WL_CONNECTED && millis() - start < timeoutMs) { delay(300); Serial.print('.'); }
  Serial.println();
  if (WiFi.status() == WL_CONNECTED) {
    Serial.print("[WiFi] OK, IP: ");
    Serial.println(WiFi.localIP());
  } else {
    Serial.println("[WiFi] gagal. Pompa hanya bisa diuji dari Serial (A500/B500).");
  }
}

// ==================== Setup ====================
/** Penyebab reset terakhir: BROWNOUT = daya kurang, panic = bug, SW = watchdog. */
const char *resetReasonText(esp_reset_reason_t r) {
  switch (r) {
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

/** Versi pendek sebab reset supaya pas di LCD 16 kolom (tanpa Serial Monitor). */
const char *shortResetReason(esp_reset_reason_t r) {
  switch (r) {
    case ESP_RST_POWERON: return "POWER-ON";
    case ESP_RST_EXT: return "RESET EN";
    case ESP_RST_SW: return "SOFT RESET";
    case ESP_RST_PANIC: return "PANIC";
    case ESP_RST_INT_WDT: return "INT WDT";
    case ESP_RST_TASK_WDT: return "TASK WDT";
    case ESP_RST_WDT: return "WDT";
    case ESP_RST_BROWNOUT: return "BROWNOUT";
    case ESP_RST_DEEPSLEEP: return "DEEP SLEEP";
    default: return "TIDAK DIKETAHUI";
  }
}

// Penghitung boot di RTC memory: tidak menulis flash (aman walau boot loop) dan
// bertahan antar-reset. Nomor yang terus naik saat alat dicolok = board restart.
RTC_NOINIT_ATTR static uint32_t rtcBootMagic;
RTC_NOINIT_ATTR static uint32_t rtcBootCount;
constexpr uint32_t BOOT_MAGIC = 0x484F5254UL;   // penanda isi RTC memory valid

/**
 * Sebab boot ditampilkan di LCD 2-4 detik. Ini pengganti Serial Monitor saat alat
 * dicolok ke stopkontak: "BOOT #3 / BROWNOUT" berulang = catu daya jatuh, bukan bug.
 */
void showBootDiagnosis() {
  if (!lcdOk) return;
  if (rtcBootMagic != BOOT_MAGIC) { rtcBootMagic = BOOT_MAGIC; rtcBootCount = 0; }
  rtcBootCount++;
  const esp_reset_reason_t reason = esp_reset_reason();
  const bool brownout = (reason == ESP_RST_BROWNOUT);
  char line[LCD_COLS + 1];
  snprintf(line, sizeof(line), "BOOT #%lu", (unsigned long)rtcBootCount);
  showLine(0, line);
  showLine(1, brownout ? "DAYA KURANG 5V!" : shortResetReason(reason));
  delay(brownout ? 4000 : 2000);
}

void setup() {
  Serial.begin(115200);
  delay(200);
  Serial.println();
  Serial.printf("[BOOT] reset sebelumnya: %s (%d)\n",
                resetReasonText(esp_reset_reason()), (int)esp_reset_reason());

  // Relay dikunci OFF sebelum pin menjadi OUTPUT.
  setPumpPin(PIN_PUMP_A, false);
  setPumpPin(PIN_PUMP_B, false);
  pinMode(PIN_PUMP_A, OUTPUT);
  pinMode(PIN_PUMP_B, OUTPUT);
  stopPumps(false);

  analogReadResolution(12);
  analogSetAttenuation(ADC_11db);
  pinMode(PIN_PH, INPUT);
  pinMode(PIN_TDS, INPUT);

  Serial.println("[BOOT] I2C & scan");
  Wire.begin(PIN_SDA, PIN_SCL);
  Wire.setClock(100000);
  scanI2c();                                     // DS3231 harus muncul di 0x68

  rtcOk = rtc.begin();
  if (!rtcOk) {
    Serial.println("[RTC] DS3231 tidak terdeteksi. Cek VCC 3.3V, SDA=21, SCL=22, pull-up 4.7k.");
    Serial.println("[RTC] Alat tetap jalan: jam dari NTP selama WiFi tersambung.");
  } else if (rtc.lostPower()) {
    Serial.println("[RTC] kehilangan daya, jam akan diisi dari NTP.");
  }

  const uint8_t lcdAddress = findLcdAddress();
  if (lcdAddress) {
    lcd = new LiquidCrystal_I2C(lcdAddress, LCD_COLS, LCD_ROWS);
    lcd->init();
    lcd->backlight();
    lcdOk = true;
    showLine(0, "HortiSync DFT");
    Serial.printf("[LCD] %ux%u ditemukan di 0x%02X\n", LCD_COLS, LCD_ROWS, lcdAddress);
  } else {
    Serial.println("[LCD] tidak ditemukan (0x27/0x3F). Layar dilewati.");
  }

  showBootDiagnosis();          // sebab reset tampil di LCD (pengganti Serial Monitor)

#if RELAY_SELFTEST
  // Brownout berulang: jangan menyalakan coil lagi supaya alat tetap bisa boot dan
  // menampilkan status sensor/daya. Uji relay diulang setelah daya dibereskan.
  if (esp_reset_reason() == ESP_RST_BROWNOUT && rtcBootCount >= 3) {
    showLine(0, "Tes relay lewat");
    showLine(1, "DAYA KURANG 5V!");
    delay(2500);
  } else {
    relaySelfTest();
  }
#endif

  // Tanpa laptop, layar harus langsung membuktikan alat hidup: tampilkan hasil
  // sensor sebelum menunggu WiFi (timeout 15 dtk) dan NTP (10 dtk).
  bacaSensor();
  updateDisplay();

  connectWifiBlocking();
  netClient.setInsecure();   // uji cepat; pasang root CA untuk verifikasi penuh
  syncTime();
  bacaSensor();
  lastScheduleEpoch = nowEpochLocal();

  Serial.printf("[BOOT] RTC:%s LCD:%s WiFi:%s\n", rtcOk ? "OK" : "ERR", lcdOk ? "OK" : "ERR",
                WiFi.status() == WL_CONNECTED ? "OK" : "ERR");
  Serial.println("[BOOT] Perintah Serial: A500 | B500 | AB800 | V | T | TR | I | S");
  updateDisplay();
}

void loop() {
  serviceSerial();
  servicePumpStop();
  ensureWifi();
  expireServerMixingHold();

  const uint32_t nowMs = millis();

  // 1) Sampling sensor tiap detik.
  if (nowMs - lastSampleMs >= SAMPLE_INTERVAL_MS) { lastSampleMs = nowMs; bacaSensor(); }

  // 2) Konfigurasi + perintah web. Ditahan selama pompa menyala: request HTTPS
  //    blocking bisa membuat relay telat ditutup.
  if (!pumpRunning && nowMs - lastConfigMs >= CONFIG_POLL_MS) { lastConfigMs = nowMs; pollConfig(); }

  // 3) Aktuasi: manual, closed-loop TDS, lalu jadwal AB mix.
  serviceManualDose();
  maybeAutoDose();
  maybeScheduledDose();

  // 4) Kirim data saat pompa tidak berjalan.
  if (!pumpRunning && (immediateSend || nowMs - lastSendMs >= SEND_INTERVAL_MS)) {
    lastSendMs = nowMs;
    immediateSend = false;
    sendReading();
  }

  // 5) Sinkron jam: awal, tiap 24 jam, atau ulangi bila jam belum ada.
  if (WiFi.status() == WL_CONNECTED) {
    const bool retry = (uint32_t)(nowMs - lastNtpAttemptMs) >= NTP_RETRY_MS;
    const bool needFirst = (lastNtpSyncMs == 0) && retry;
    const bool resync = (lastNtpSyncMs != 0) && ((uint32_t)(nowMs - lastNtpSyncMs) >= NTP_RESYNC_MS);
    const bool clockMissing = !clockReady() && retry;
    if (needFirst || resync || clockMissing) syncTime();
  }

  // 6) Layar + ringkasan Serial tiap detik.
  if (nowMs - lastDisplayMs >= 1000) {
    lastDisplayMs = nowMs;
    updateDisplay();

    struct tm p;
    breakDownLocal(nowEpochLocal(), p);
    Serial.printf("[STATUS] %02d:%02d:%02d mode=%s run=%d pH=%.2f TDS=%.0f setpoint=%d pompa=%s%s%s\n",
                  p.tm_hour, p.tm_min, p.tm_sec, deviceMode.c_str(), deviceRunning ? 1 : 0,
                  phValue, tdsValue, setpointPpm, pumpAOn ? "A" : "", pumpBOn ? "B" : "",
                  mixingActive() ? " TUNGGU-ADUK" : "");
  }

  delay(5);
}






