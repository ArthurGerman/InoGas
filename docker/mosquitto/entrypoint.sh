#!/bin/sh
# Gera usuários e ACL a partir das variáveis do .env, para o projeto subir
# só com "docker compose up --build" (sem arquivos de senha versionados).
set -e

AUTH=/tmp/mosquitto-auth
mkdir -p "$AUTH"

rm -f "$AUTH/passwords"
mosquitto_passwd -b -c "$AUTH/passwords" "$MQTT_SENSOR_USER" "$MQTT_SENSOR_PASSWORD"
mosquitto_passwd -b "$AUTH/passwords" "$MQTT_USERNAME" "$MQTT_PASSWORD"

cat > "$AUTH/acl" <<ACL
user $MQTT_SENSOR_USER
topic write inogas/sensores/$MQTT_SENSOR_USER/leituras

user $MQTT_USERNAME
topic read inogas/sensores/+/leituras
ACL

# Se o processo roda como root, o Mosquitto (que troca para o usuário "mosquitto") precisa ser dono.
chown mosquitto:mosquitto "$AUTH/passwords" "$AUTH/acl" 2>/dev/null || true
chmod 600 "$AUTH/passwords" "$AUTH/acl"

exec /docker-entrypoint.sh mosquitto -c /mosquitto/config/mosquitto.conf