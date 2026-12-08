#include <Wire.h>
//#include <LiquidCrystal_I2C.h>
#include <math.h>
#include <WiFi.h>
#include <PubSubClient.h>
#include "secrets.h"  // WIFI_SSID, WIFI_PASSWORD, MQTT_SERVER, MQTT_PORT, MQTT_USER, MQTT_PASSWORD

// Pinos
#define MQ2_PIN   32
#define LED_VERDE  25
#define LED_AMARELO 26
#define LED_VERMELHO 27
#define BUZZER_PIN    4
#define BUZZER_CHANNEL 0

// MQTT (precisa bater com a ACL do broker)
const char* MQTT_CLIENT_ID = "esp32-sensor-1";  // deve ser único por placa
const char* MQTT_TOPIC     = "inogas/sensores/esp32-sensor-1/leituras";

WiFiClient wifiClient;
PubSubClient mqtt(wifiClient);

// Controle de tempo (sem delay, para o alarme local nunca travar)
const unsigned long INTERVALO_LEITURA   = 1000;  // ms
const unsigned long INTERVALO_RECONEXAO = 5000;  // ms
unsigned long ultimaLeitura = 0;
unsigned long ultimaTentativaWifi = 0;
unsigned long ultimaTentativaMqtt = 0;

// LCD I2C (pinos padrão do ESP32)
//LiquidCrystal_I2C lcd(0x27, 16, 2);




// ------------------ Parâmetros de calibração do MQ-2 ----------------------
#define RL 5.0        // Resistência de carga do módulo (geralmente 5k ohm, cheque a placa)
#define R0 10.0        // Resistência em ar limpo (calibrar - valor típico aproximado)
#define VCC 3.3

// Curva aproximada para GLP (LPG) - datasheet MQ-2
// PPM = a * (Rs/Ro)^b
#define CURVE_A 574.25
#define CURVE_B -2.222

// Limites de alerta (em PPM) - ajuste conforme seu projeto
#define LIMITE_BAIXO 200
#define LIMITE_MEDIO 500





// ---------------------------- Funções ------------------------
void setup() {
  Serial.begin(115200);

  pinMode(LED_VERDE, OUTPUT);
  pinMode(LED_AMARELO, OUTPUT);
  pinMode(LED_VERMELHO, OUTPUT);


  // Configura o buzzer via PWM (LEDC)
  ledcAttach(BUZZER_PIN, 2000, 8); // pino, frequência 2000Hz, resolução 8 bits
  ledcWrite(BUZZER_PIN, 0);        // começa desligado


  // Inicializa o LCD usando os pinos padrão de I2C do ESP32 (SDA=21, SCL=22)
  //Wire.begin(21, 22); // SDA=21, SCL=22
  //lcd.init();
  //lcd.backlight();

  //lcd.setCursor(0, 0);
  //lcd.print("Sensor MQ-2");
  //lcd.setCursor(0, 1);
  //lcd.print("Aquecendo...");
  //delay(2000); // simula tempo de aquecimento
  //lcd.clear();


  // Conecta a uma rede Wi-Fi existente (modo station)
  WiFi.mode(WIFI_STA);
  WiFi.setAutoReconnect(true);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);

  Serial.print("Conectando ao Wi-Fi");
  unsigned long inicio = millis();
  while (WiFi.status() != WL_CONNECTED && millis() - inicio < 15000) {
    delay(500);
    Serial.print(".");
  }
  Serial.println();

  if (WiFi.status() == WL_CONNECTED) {
    Serial.print("Wi-Fi conectado. IP: ");
    Serial.println(WiFi.localIP());
  } else {
    Serial.println("Sem Wi-Fi por enquanto. O alarme local continua funcionando.");
  }

  // Configura o broker e força a 1ª tentativa de conexão logo no loop
  mqtt.setServer(MQTT_SERVER, MQTT_PORT);
  ultimaTentativaMqtt = millis() - INTERVALO_RECONEXAO;
}

float lerPPM() {
  int leitura = analogRead(MQ2_PIN); // 0-4095
  /*float tensao = leitura * (VCC / 4095.0);

  if (tensao <= 0.01) tensao = 0.01; // evita divisão por zero

  // Calcula Rs (resistência do sensor)
  float Rs = ((VCC * RL) / tensao) - RL;

  // Razão Rs/Ro
  float razao = Rs / R0;

  // Aplica a curva logarítmica para obter PPM
  float ppm = CURVE_A * pow(razao, CURVE_B);*/

  //return ppm;
  return leitura;
}

void atualizarLedsEBuzzer(float ppm) {

  if (ppm < LIMITE_BAIXO) {

    digitalWrite(LED_VERDE, HIGH);
    digitalWrite(LED_AMARELO, LOW);
    digitalWrite(LED_VERMELHO, LOW);
    ledcWrite(BUZZER_PIN, 0); // buzzer desligado

  } else if (ppm < LIMITE_MEDIO) {

    digitalWrite(LED_VERDE, LOW);
    digitalWrite(LED_AMARELO, HIGH);
    digitalWrite(LED_VERMELHO, LOW);
    ledcWriteTone(BUZZER_PIN, 1000);
  } else {

    digitalWrite(LED_VERDE, LOW);
    digitalWrite(LED_AMARELO, LOW);
    digitalWrite(LED_VERMELHO, HIGH);
    ledcWriteTone(BUZZER_PIN, 2000);
  }

}

// Mantém Wi-Fi e MQTT conectados, sem bloquear o loop por muito tempo
void garantirConexoes() {
  unsigned long agora = millis();

  if (WiFi.status() != WL_CONNECTED) {
    if (agora - ultimaTentativaWifi >= INTERVALO_RECONEXAO) {
      ultimaTentativaWifi = agora;
      Serial.println("Wi-Fi desconectado. Tentando reconectar...");
      WiFi.reconnect();
    }
    return;
  }

  if (!mqtt.connected() && agora - ultimaTentativaMqtt >= INTERVALO_RECONEXAO) {
    ultimaTentativaMqtt = agora;
    Serial.print("Conectando ao broker MQTT...");
    if (mqtt.connect(MQTT_CLIENT_ID, MQTT_USER, MQTT_PASSWORD)) {
      Serial.println(" conectado");
    } else {
      Serial.print(" falhou, rc=");
      Serial.println(mqtt.state());
    }
  }
}

void enviarLeitura(float valor) {

  if (!mqtt.connected()) {
    Serial.println("MQTT desconectado. Leitura nao enviada.");
    return;
  }

  const char* status;
  if (valor <= LIMITE_BAIXO) {
    status = "Normal";
  } else if (valor <= LIMITE_MEDIO) {
    status = "Medio";
  } else {
    status = "Extremo";
  }

  char corpo[64];
  snprintf(corpo, sizeof(corpo), "{\"valor\":%d,\"status\":\"%s\"}", (int)round(valor), status);

  bool ok = mqtt.publish(MQTT_TOPIC, corpo);
  Serial.printf("Publicacao MQTT: %s (%s)\n", ok ? "ok" : "falhou", corpo);
}

void loop() {
  garantirConexoes();

  if (mqtt.connected()) {
    mqtt.loop();
  }

  unsigned long agora = millis();
  if (agora - ultimaLeitura >= INTERVALO_LEITURA) {
    ultimaLeitura = agora;

    float ppm = lerPPM();

    Serial.print("PPM: ");
    Serial.println(ppm);

    atualizarLedsEBuzzer(ppm);
    enviarLeitura(ppm);

    //lcd.setCursor(0, 0);
    //lcd.print("Gas: ");
    //lcd.print(ppm, 1);
    //lcd.print(" ppm   ");

    //lcd.setCursor(0, 1);
    /*if (ppm < LIMITE_BAIXO) {
      lcd.print("Status: OK      ");
    } else if (ppm < LIMITE_MEDIO) {
      lcd.print("Status: ATENCAO ");
    } else {
      lcd.print("Status: PERIGO! ");
    }*/
  }

  delay(10);
}