<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use JsonException;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;
use Throwable;

class ConsumirMqtt extends Command
{
    protected $signature = 'mqtt:consumir';

    protected $description = 'Consome as leituras publicadas no broker MQTT';

    public function handle(): int
    {
        while (true) {
            try {
                $mqtt = new MqttClient(
                    config('services.mqtt.host'),
                    config('services.mqtt.port'),
                    config('services.mqtt.client_id'),
                );

                $settings = (new ConnectionSettings())
                    ->setUsername(config('services.mqtt.username'))
                    ->setPassword(config('services.mqtt.password'))
                    ->setConnectTimeout(5)
                    ->setKeepAliveInterval(30);

                $mqtt->connect($settings, true);

                $this->info('Conectado ao broker MQTT.');

                $mqtt->subscribe(
                    config('services.mqtt.topic'),
                    function (string $topic, string $message): void {
                        try {
                            $dados = json_decode(
                                $message,
                                true,
                                512,
                                JSON_THROW_ON_ERROR,
                            );
                        } catch (JsonException $e) {
                            Log::warning('Mensagem MQTT com JSON inválido.', [
                                'topic' => $topic,
                                'erro' => $e->getMessage(),
                            ]);

                            return;
                        }

                        if (
                            ! is_array($dados)
                            || ! isset($dados['valor'], $dados['status'])
                            || ! is_numeric($dados['valor'])
                            || ! is_string($dados['status'])
                        ) {
                            Log::warning('Mensagem MQTT fora do formato esperado.', [
                                'topic' => $topic,
                            ]);

                            return;
                        }

                        try {
                            $resposta = Http::timeout(5)->post(
                                rtrim(config('app.url'), '/') . '/api/leitura-atual',
                                $dados,
                            );

                            if (! $resposta->successful()) {
                                Log::error('Laravel rejeitou a leitura recebida por MQTT.', [
                                    'status_http' => $resposta->status(),
                                    'resposta' => $resposta->body(),
                                ]);
                            }
                        } catch (ConnectionException $e) {
                            Log::error('Não foi possível enviar a leitura ao Laravel.', [
                                'erro' => $e->getMessage(),
                            ]);
                        }
                    },
                    0,
                );

                $mqtt->loop(true);
            } catch (Throwable $e) {
                Log::error('Consumidor MQTT desconectado ou indisponível.', [
                    'erro' => $e->getMessage(),
                ]);

                $this->error('Falha no MQTT. Nova tentativa em 5 segundos.');
                sleep(5);
            }
        }
    }
}