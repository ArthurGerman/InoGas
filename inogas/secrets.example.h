#pragma once

// Copie este arquivo para "secrets.h" e preencha. O secrets.h NAO deve ser versionado.

// Rede Wi-Fi existente
#define WIFI_SSID     "NOME_DA_SUA_REDE"
#define WIFI_PASSWORD "SENHA_DA_SUA_REDE"

// Broker MQTT: IP fixo (ou reserva DHCP) do computador que roda o Docker
#define MQTT_SERVER   "IP fixo do computador" // Ex: 192.168.0.105
#define MQTT_PORT     1883
#define MQTT_USER     "esp32-sensor-1"
#define MQTT_PASSWORD "MESMA_SENHA_DE_MQTT_SENSOR_PASSWORD_DO_ENV"