#include <WiFi.h>
#include <WiFiClientSecure.h>
#include <PubSubClient.h>
#include <Wire.h>
#include <Adafruit_GFX.h>
#include <Adafruit_SSD1306.h>
#include <DHT.h>
#include <ESP32Servo.h>

// Konfigurasi
#define WIFI_SSID      "RN 15 Pro 5G"
#define WIFI_PASSWORD  "11111111"
#define MQTT_HOST      "64d96267adb14e9db047c05f54bf1e27.s1.eu.hivemq.cloud"
#define MQTT_PORT      8883
#define MQTT_USER      "project_ppl"
#define MQTT_PASS      "project_PPL_d_4_2026"
#define MQTT_CLIENT_ID "esp32-sensor-01"
#define TOPIC_CONDITIONS "gudang/gdg01/kondisi"
#define TOPIC_CONTROL    "gudang/gdg01/kontrol"

#define DHTPIN     33
#define DHTTYPE    DHT22
#define BUZZER_PIN 25
#define SERVO_PIN  13

#define FAN_PIN         27
#define RELAY_KIPAS     32
#define RELAY_PEMANAS   26
#define RELAY_ATOMIZER  14

#define OLED_ADDR  0x3C

const int fanDuty[]      = {0, 60, 82, 103, 125, 147, 168, 190, 212, 233, 255};

int targetVentilasi = 0;
int targetKipas = 0;
bool sirenActive = false;
bool kipas2Active = false;
bool pemanasActive = false;
bool atomizerActive = false;
unsigned long sirenTimer = 0;
unsigned long fanTimer = 0;

Adafruit_SSD1306 display(128, 64, &Wire, -1);
DHT dht(DHTPIN, DHTTYPE);
WiFiClientSecure net;
PubSubClient client(net);
Servo myServo;

void updateDisplay(String msg) {
  display.clearDisplay();
  display.setTextSize(1);
  display.setTextColor(SSD1306_WHITE);
  display.setCursor(0, 20);
  display.println(msg);
  display.display();
}

void setup_wifi() {
  updateDisplay("Menghubungkan WiFi...");
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  while (WiFi.status() != WL_CONNECTED) { delay(500); Serial.print("."); }
  updateDisplay("Berhasil WiFi");
  delay(2000);
}

void callback(char* topic, byte* payload, unsigned int length) {
  String msg = "";
  for (unsigned int i = 0; i < length; i++) {
    msg += (char)payload[i];
  }
  Serial.print("Pesan masuk [");
  Serial.print(topic);
  Serial.print("]: ");
  Serial.println(msg);

  // Parse ventilasi dari JSON
  int ventIdx = msg.indexOf("\"ventilasi\":");
  if (ventIdx != -1) {
    int start = ventIdx + 12;
    int end = msg.indexOf(",", start);
    if (end == -1) end = msg.indexOf("}", start);
    if (end != -1) {
      targetVentilasi = msg.substring(start, end).toInt();
      int servoAngle = map(targetVentilasi, 0, 100, 0, 90);
      myServo.write(servoAngle);
    }
  }

  // Parse kipas (PWM, kecepatan) dari JSON
  int kipasIdx = msg.indexOf("\"kipas\":");
  if (kipasIdx != -1) {
    int start = kipasIdx + 8;
    int end = msg.indexOf(",", start);
    if (end == -1) end = msg.indexOf("}", start);
    if (end != -1) {
      targetKipas = msg.substring(start, end).toInt();
      int idx = targetKipas / 10;
      if (idx < 0) idx = 0;
      if (idx > 10) idx = 10;
      ledcWrite(FAN_PIN, fanDuty[idx]);
    }
  }

  // Parse kipas2 (relay) dari JSON
  int kipas2Idx = msg.indexOf("\"kipas2\":");
  if (kipas2Idx != -1) {
    int start = kipas2Idx + 9;
    int end = msg.indexOf(",", start);
    if (end == -1) end = msg.indexOf("}", start);
    if (end != -1) {
      kipas2Active = (msg.substring(start, end).toInt() == 1);
      digitalWrite(RELAY_KIPAS, kipas2Active ? HIGH : LOW);
    }
  }

  // Parse pemanas (relay) dari JSON
  int pemanasIdx = msg.indexOf("\"pemanas\":");
  if (pemanasIdx != -1) {
    int start = pemanasIdx + 10;
    int end = msg.indexOf(",", start);
    if (end == -1) end = msg.indexOf("}", start);
    if (end != -1) {
      pemanasActive = (msg.substring(start, end).toInt() == 1);
      digitalWrite(RELAY_PEMANAS, pemanasActive ? HIGH : LOW);
    }
  }

  // Parse atomizer (relay) dari JSON
  int atomizerIdx = msg.indexOf("\"atomizer\":");
  if (atomizerIdx != -1) {
    int start = atomizerIdx + 11;
    int end = msg.indexOf(",", start);
    if (end == -1) end = msg.indexOf("}", start);
    if (end != -1) {
      atomizerActive = (msg.substring(start, end).toInt() == 1);
      digitalWrite(RELAY_ATOMIZER, atomizerActive ? HIGH : LOW);
    }
  }

  // Parse siren dari JSON
  int sirenIdx = msg.indexOf("\"siren\":");
  if (sirenIdx != -1) {
    int start = sirenIdx + 8;
    int end = msg.indexOf(",", start);
    if (end == -1) end = msg.indexOf("}", start);
    if (end != -1) {
      int sirenVal = msg.substring(start, end).toInt();
      if (sirenVal == 1) {
        sirenActive = true;
        sirenTimer = millis();
        Serial.println("Siren alarm dipicu selama 1 menit!");
      } else if (sirenVal == 0) {
        sirenActive = false;
        noTone(BUZZER_PIN);
        Serial.println("Siren alarm dinonaktifkan secara manual!");
      }
    }
  }
}

void reconnect() {
  while (!client.connected()) {
    updateDisplay("Menghubungkan MQTT...");
    if (client.connect(MQTT_CLIENT_ID, MQTT_USER, MQTT_PASS)) {
      updateDisplay("Berhasil MQTT");
      client.subscribe(TOPIC_CONTROL);
      delay(2000);
    } else {
      updateDisplay("Gagal MQTT, retrying...");
      delay(5000);
    }
  }
}

void setup() {
  Serial.begin(115200);
  pinMode(DHTPIN, INPUT_PULLUP);
  dht.begin();

  // Init Relay (aktif HIGH)
  pinMode(RELAY_KIPAS, OUTPUT);
  pinMode(RELAY_PEMANAS, OUTPUT);
  pinMode(RELAY_ATOMIZER, OUTPUT);
  digitalWrite(RELAY_KIPAS, LOW);
  digitalWrite(RELAY_PEMANAS, LOW);
  digitalWrite(RELAY_ATOMIZER, LOW);

  // Init Servo
  myServo.setPeriodHertz(50);
  myServo.attach(SERVO_PIN, 500, 2400);
  myServo.write(0);

  // Init Kipas PWM
  ledcAttach(FAN_PIN, 500, 8);
  ledcWrite(FAN_PIN, 0);

  if (!display.begin(SSD1306_SWITCHCAPVCC, OLED_ADDR)) { for (;;); }

  net.setInsecure();
  client.setServer(MQTT_HOST, MQTT_PORT);
  client.setCallback(callback);
  setup_wifi();
  reconnect();

  tone(BUZZER_PIN, 2000); delay(100); noTone(BUZZER_PIN);
  delay(100);
  tone(BUZZER_PIN, 2000); delay(100); noTone(BUZZER_PIN);

  fanTimer = millis();
}

void loop() {
  if (!client.connected()) reconnect();
  client.loop();

  // Logika bunyi buzzer alarm 1 menit
  if (sirenActive) {
    if (millis() - sirenTimer < 60000) {
      // Bunyikan buzzer berkedip (beep beep) tiap 500ms
      if ((millis() / 500) % 2 == 0) {
        tone(BUZZER_PIN, 2000);
      } else {
        noTone(BUZZER_PIN);
      }
    } else {
      sirenActive = false;
      noTone(BUZZER_PIN);
      Serial.println("Durasi alarm 1 menit selesai.");
    }
  }

  if (millis() - fanTimer >= 5000) {
    Serial.printf("Fan freq actual: %d Hz\n", ledcReadFreq(FAN_PIN));
    Serial.printf("Fan duty actual: %d\n", ledcRead(FAN_PIN));
    Serial.printf("Target Vent: %d%%, Kipas: %d%%\n", targetVentilasi, targetKipas);
    fanTimer = millis();
  }

  static unsigned long lastDisplay = 0;
  static unsigned long lastMqtt = 0;
  static float lastT = 0.0;
  static float lastH = 0.0;
  static bool firstReadDone = false;

  unsigned long now = millis();

  // Update Pembacaan DHT & Layar OLED
  if (now - lastDisplay >= 1000) {
    lastDisplay = now;
    float h = dht.readHumidity();
    float t = dht.readTemperature();

    if (!isnan(h) && !isnan(t)) {
      lastT = t;
      lastH = h;
      firstReadDone = true;
    }

    display.clearDisplay();

    if (!firstReadDone) {
      Serial.println("Gagal membaca dari sensor DHT!");
      display.setCursor(0, 0);
      display.setTextSize(1);
      display.println("Sensor Error");
    } else {
      display.setCursor(0, 0);
      display.setTextSize(1);
      display.println("Data Terkini:");
      display.setTextSize(2);
      display.setCursor(0, 20);
      display.print(lastT, 1); display.println(" C");
      display.setCursor(0, 45);
      display.print(lastH, 1); display.println(" %");
    }

    display.setTextSize(1);
    display.setCursor(80, 0);
    display.print("V:");
    display.print(targetVentilasi);
    display.print("%");
    display.setCursor(80, 10);
    display.print("K:");
    display.print(targetKipas);
    display.print("%");
    display.setCursor(80, 20);
    display.print("K2:");
    display.print(kipas2Active ? 1 : 0);
    display.setCursor(80, 30);
    display.print("P:");
    display.print(pemanasActive ? 1 : 0);
    display.setCursor(80, 40);
    display.print("A:");
    display.print(atomizerActive ? 1 : 0);

    display.display();
  }

  // Kirim data ke MQTT tiap 15 detik
  if (now - lastMqtt >= 15000) {
    lastMqtt = now;
    if (firstReadDone) {
      String payload = "{\"suhu\":" + String(lastT, 1) + ",\"kelembapan\":" + String(lastH, 1) + "}";
      client.publish(TOPIC_CONDITIONS, payload.c_str());
      Serial.println("Data terkirim ke MQTT: " + payload);
    } else {
      Serial.println("Gagal mengirim ke MQTT: Sensor belum terbaca");
    }
  }
}
