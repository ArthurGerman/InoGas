# InoGas

Sistema distribuído de monitoramento e alerta de vazamento de gás GLP para residências: um sensor MQ-2 ligado a uma ESP32 envia as leituras por MQTT a uma aplicação web (Laravel e MySQL) que roda em containers e mostra o painel em tempo real, para moradores e responsáveis, registrando cada alerta.

## Arquitetura

Containers, rede interna, portas publicadas, volumes e o sentido das chamadas:

![Diagrama da infraestrutura](docs/arquitetura.png)

Computador, roteador e placa (ESP32) na rede física:

![Diagrama da rede](docs/rede.png)

| Serviço | Imagem | Função | Instâncias |
|---|---|---|---|
| `front` | `nginx:1.27-alpine` | Porta de entrada (`8080`) e balanceador entre as réplicas do `back` | 1 |
| `back` | `inogas-app` (PHP 8.3 + Apache + Laravel) | Aplicação web e API, sem estado local | 2 |
| `db` | `mysql:8.4` | Dados, sessões e cache (volume `dbdata`) | 1 |
| `migrate` | `inogas-app` | Cria as tabelas (`migrate --force`) e termina | 1, roda uma vez |
| `mosquitto` | `eclipse-mosquitto:2` | Broker MQTT (porta `1883`), com usuários e ACL | 1 |
| `mqtt-consumer` | `inogas-app` | Assina o tópico MQTT e envia cada leitura ao Laravel pelo `front` | 1 |

Ordem de subida (healthchecks): `db` → `migrate` → `back` (2 réplicas) → `front` → `mqtt-consumer`.

O caminho de uma leitura: ESP32 → Mosquitto → `mqtt-consumer` → `front` → uma réplica do `back` → MySQL → navegador (o painel consulta `/api/leitura-atual` a cada 1 segundo).

## Hardware: esquema elétrico e protótipo

O circuito do sensor foi desenhado e simulado no Wokwi: https://wokwi.com/projects/474374412949072897

![Esquema elétrico](docs/esquema-eletrico-esp32.png)

| Componente | Ligação | Função |
|---|---|---|
| Módulo MQ-2 | `AOUT` → GPIO 32, `VCC` → 5 V, `GND` → GND | Leitura analógica do gás (o GPIO 32 pertence ao ADC1, que continua disponível com o Wi-Fi ligado) |
| LED verde | GPIO 25 → resistor → LED → GND | Nível baixo (leitura abaixo de 200) |
| LED amarelo | GPIO 26 → resistor → LED → GND | Atenção (200 a 499) |
| LED vermelho | GPIO 27 → resistor → LED → GND | Perigo (500 ou mais) |
| Buzzer | GPIO 4 → buzzer → GND | Tom de 1 kHz (atenção) ou 2 kHz (perigo), por PWM |
| LCD I2C 16x2 | `SDA` → GPIO 21, `SCL` → GPIO 22, `VCC` → 5 V, `GND` → GND | Consta no esquema, mas o código dele está comentado no firmware atual |

Os limites de 200 e 500 estão no firmware, e por isso o alarme local (LEDs e buzzer) funciona mesmo sem Wi-Fi, broker ou servidor.

No protótipo montado em placa perfurada, o LCD não foi instalado, e a placa é alimentada por um suporte de baterias ligado a um módulo conversor de tensão DC-DC com ajuste (sem cabo USB):

![Protótipo completo](docs/projeto-pronto-1.jpeg)

![Detalhe da placa em funcionamento, com o LED verde aceso](docs/projeto-pronto-2.jpeg)

### Case

A caixa que abriga a placa foi modelada no Tinkercad: https://www.tinkercad.com/things/h3piTzd42j1-case-inogas-v2?sharecode=NTl5kC6c4qw-_Dc6cwxxzT23pjF_RWAE5YHnN3IUpZ0

![Case fechada](docs/case-fechada.jpeg)

![Case aberta, com a placa dentro](docs/case-aberta.jpeg)

## Requisitos

- Docker Engine com Docker Compose v2 (`docker compose version`).
- Portas `8080` e `1883` livres no computador.
- Para a placa: Arduino IDE com a biblioteca PubSubClient (Nick O'Leary).

## Como executar

1. Clone o projeto:
   ```bash
   git clone https://github.com/ArthurGerman/InoGas
   cd InoGas/
   ```
2. Crie o arquivo de configuração:
   ```bash
   cp .env.example .env
   sed -i "s|^APP_KEY=.*|APP_KEY=base64:$(openssl rand -base64 32)|" .env
   ```
   Abra o `.env` e troque as senhas `DB_PASSWORD`, `DB_ROOT_PASSWORD`, `MQTT_PASSWORD` e `MQTT_SENSOR_PASSWORD`.
3. Suba tudo com um comando (a primeira vez baixa imagens e compila os assets, e demora alguns minutos):
   ```bash
   docker compose up -d --build
   ```
4. Acesse http://localhost:8080 e crie a conta de responsável pela tela de cadastro.
5. Confira os containers:
   ```bash
   docker compose ps
   ```
   Esperado: `db`, `front` e as duas réplicas de `back` como `healthy`; `mosquitto` e `mqtt-consumer` em `Up`; `migrate` encerrado com sucesso (`Exited (0)`).

### Testar sem a ESP32

```bash
docker compose exec mosquitto mosquitto_pub -h localhost \
  -u esp32-sensor-1 -P SENHA_DO_SENSOR \
  -t inogas/sensores/esp32-sensor-1/leituras \
  -m '{"valor":350,"status":"Medio"}'

curl http://localhost:8080/api/leitura-atual
```
A resposta deve trazer o valor 350, e o painel passa a mostrar a leitura. Valores acima de 200 abrem um alerta, e voltar a 200 ou menos o encerra.

### Conectar a ESP32

1. Na pasta `inogas/`, copie `secrets.example.h` para `secrets.h` e preencha o Wi-Fi, o IP do computador (`hostname -I` no Linux, `ipconfig` no Windows) e a senha do usuário `esp32-sensor-1` (a mesma de `MQTT_SENSOR_PASSWORD`).
2. Abra `inogas/inogas.ino` na Arduino IDE, grave na placa e abra o Monitor Serial a 115200. Deve aparecer "conectado" ao broker e "Publicacao MQTT: ok".
3. O computador precisa ter IP fixo (ou reserva DHCP no roteador), porque o IP vai no código da placa.

### Parar

```bash
docker compose down        # para e remove os containers; os dados continuam nos volumes
docker compose down -v     # também apaga os volumes (apaga o banco!)
```

## Como provocar as falhas

Os nomes abaixo assumem a pasta do projeto chamada `inogas`. Confira os nomes reais com `docker compose ps`.

```bash
docker compose ps                                  # estado de todos os containers
docker compose logs -f back                        # requisições chegando nas duas réplicas
while true; do curl -s -o /dev/null -w "%{http_code}\n" http://localhost:8080/up; sleep 0.5; done
```

```bash
# 1) Uma réplica do back: mata o processo; o Docker reinicia sozinho
sudo kill -9 $(docker inspect -f '{{.State.Pid}}' inogas-back-1)
docker compose ps back

# 2) Todas as réplicas do back
docker compose stop back        # restaurar: docker compose start back
docker compose logs --tail 20 mqtt-consumer   # mostra as leituras rejeitadas (status 502)

# 3) Frontend (Nginx)
docker compose stop front       # restaurar: docker compose start front

# 4) Banco
docker compose stop db          # restaurar: docker compose start db

# 5) Broker MQTT
docker compose stop mosquitto   # restaurar: docker compose start mosquitto

# 6) Consumidor MQTT: mata o processo; o Docker reinicia sozinho
sudo kill -9 $(docker inspect -f '{{.State.Pid}}' inogas-mqtt-consumer-1)
```

Observação: um container parado com `docker stop` ou `docker compose stop` não é reiniciado pela política `restart: unless-stopped`, e só volta com `start`. Para simular uma queda de verdade e ver o reinício automático, use o `kill -9` no processo, como nos itens 1 e 6.

## Tabela de falhas

| Componente que cai | O usuário percebe? | Como o sistema reage | Dados perdidos | Como demonstramos |
|---|---|---|---|---|
| Uma réplica do `back` | Não. O painel segue recebendo dados. | O Nginx envia as requisições para a outra réplica. O Docker reinicia a que caiu, e ela volta `healthy` em segundos. | Nenhum (o estado fica no MySQL). No máximo uma requisição em andamento naquele instante pode falhar. | `kill -9` no processo de uma réplica, com o painel aberto; `docker compose logs back` mostra as duas réplicas atendendo |
| Todas as réplicas do `back` | Sim. Aparece a página "Sistema temporariamente indisponível". | O `front` continua no ar e responde com a página amigável. As réplicas só voltam com `start` (parada manual). | Nenhum dado gravado. As leituras que chegam nesse intervalo são rejeitadas com 502 (confirmado no log do `mqtt-consumer`) e perdidas. | `docker compose stop back`, `docker compose logs --tail 20 mqtt-consumer` e depois `start back` |
| `front` (Nginx) | Sim. O site sai do ar (conexão recusada em `localhost:8080`). | Ponto único de falha, declarado como limitação. `back`, `db` e `mosquitto` seguem saudáveis, e o alarme local da ESP32 continua. | Nenhum dado gravado. As leituras do intervalo são perdidas, porque o consumer entra pelo Nginx. | `docker compose stop front` e depois `start front` |
| `db` (MySQL) | Sim. O painel mostra "500 Server Error". | `back` e `front` seguem `healthy` (o `/up` não consulta o banco), mas toda página falha, porque sessão e cache também estão no MySQL. Ao religar, o banco volta `healthy` e o painel volta a receber leituras, sem reiniciar as demais peças. | Nenhum dado já gravado (volume `dbdata`; o Histórico segue com os alertas anteriores). As leituras do intervalo são perdidas. | `docker compose stop db`, depois `docker compose start db` e conferir o painel e o Histórico |
| `mosquitto` | Parcialmente. O site segue no ar e o painel mostra "Sem sinal". | O `mqtt-consumer` tenta reconectar a cada 5 s. A ESP32 também reconecta e mantém o alarme local (LEDs e buzzer). | As leituras do intervalo (QoS 0, sem fila). O histórico anterior fica intacto. | `docker compose stop mosquitto` e depois `start mosquitto` |
| `mqtt-consumer` | Praticamente não. O painel segue recebendo dados. | O Docker reinicia o container, e ele assina o tópico de novo. | Só as leituras dos poucos segundos de reinício. | `kill -9` no processo do consumer |

Pontos únicos de falha que restam: `front`, `db`, `mosquitto` e `mqtt-consumer`. As limitações completas estão no relatório.

### Por que só uma instância de `front`, `db`, `mosquitto` e `mqtt-consumer`?

| Serviço | Motivo |
|---|---|
| `front` | Tecnicamente seria fácil, porque ele não guarda estado. O problema é que ele é o único que publica a porta 8080 no computador, e duas instâncias não podem ocupar a mesma porta do host. Para ter duas, seria preciso colocar outra camada na frente delas (outro balanceador ou um IP flutuante), e essa camada viraria o novo ponto único de falha. Além disso, todos os containers rodam no mesmo computador, então se ele cair, as duas instâncias caem juntas. Neste projeto, a replicação do front custaria complexidade e traria pouco ganho. |
| `db` | O banco guarda estado, e é aqui que a replicação deixa de ser "subir mais um". Dois MySQL não podem usar o mesmo volume, porque os dois escreveriam nos mesmos arquivos ao mesmo tempo e corromperiam os dados. A alternativa é a replicação do próprio MySQL: um servidor principal que recebe as gravações e cópias que o seguem. Isso exige configurar a sincronização, decidir qual assume se o principal cair e evitar que dois se achem o principal ao mesmo tempo. Já o back não tem esse problema, porque toda a memória dele está no banco. |
| `mosquitto` | Tem estado (assinaturas e persistência), e a ESP32 conecta em um único endereço. O Mosquitto não tem cluster nativo, e trocar de broker é uma mudança grande. |
| `mqtt-consumer` | No MQTT todo assinante recebe todas as mensagens: com duas instâncias, cada leitura seria enviada duas vezes ao Laravel. Com o mesmo `client_id`, o broker também derrubaria uma instância a cada conexão da outra. |

O `back` é o único replicado porque não guarda estado: sessão, cache e dados ficam no MySQL, e qualquer réplica atende qualquer requisição.

### Evidências

Capturas de tela de cada teste, em `docs/evidencias/`:

- Estado inicial: [`docker-compose-ps.png`](docs/evidencias/docker-compose-ps.png)
- Balanceamento (logs das duas réplicas do `back`): [`inogas-balanceamento-carga.png`](docs/evidencias/inogas-balanceamento-carga.png)
- Uma réplica do `back`: [`falha-inogas-back-1.png`](docs/evidencias/falha-inogas-back-1.png) e [`falha-inogas-back-2.png`](docs/evidencias/falha-inogas-back-2.png)
- Todas as réplicas: [`falha-inogas-back-1e2.png`](docs/evidencias/falha-inogas-back-1e2.png) e o log do consumer com as leituras rejeitadas (502): [`logs-consumer.png`](docs/evidencias/logs-consumer.png)
- `front`: [`falha-inogas-front.png`](docs/evidencias/falha-inogas-front.png)
- `db`: [`falha-inogas-db-1.png`](docs/evidencias/falha-inogas-db-1.png) (erro 500 com o banco parado), [`falha-inogas-banco.png`](docs/evidencias/falha-inogas-banco.png) (banco religado e painel recuperado) e [`falha-inogas-banco-2.png`](docs/evidencias/falha-inogas-banco-2.png) (Histórico com os alertas anteriores intactos)
- `mosquitto`: [`falha-inogas-mosquitto-1.png`](docs/evidencias/falha-inogas-mosquitto-1.png)
- `mqtt-consumer`: [`falha-inogas-mqtt-1.png`](docs/evidencias/falha-inogas-mqtt-1.png)

## Problemas comuns

- **Erro de DNS ao baixar imagens** (`failed to resolve reference`): é a rede do computador, e não o projeto. Reinicie o resolvedor de DNS ou use outro DNS e rode `docker compose up --build` de novo.
- **`env file .env not found`**: falta o passo 1 de "Como executar".
- **Porta 1883 ou 8080 em uso**: pare o Mosquitto ou o servidor local que estiver usando a porta.
- **Página sem estilo ou com links sem a porta**: confirme que está acessando por `http://localhost:8080`.

## Equipe

- Arthur Germano - Infraestrutura e Eletrônica (Atuação na infraestrutura do projeto, desde arquitetura até a implementação final, além do desenvolvimento e a prototipação da placa controladora.) 
- Elder Macena - Desenvolvimento Backend e Frontend (Atuação tanto no backend quanto no frontend do projeto, realizado projeções, implementações, testes e correções de falhas lógicas.)
- Gabriel Luna - Design e Frontend (Atuação tanto no design quanto no frontend do projeto, realizado projeções, implementações, testes e correções de falhas lógicas.)
- Lucas Bezerra - Frontend e prototipação da case (Atuação no frontend do projeto, realizando implementações, testes e correções de falhas lógicas, além do desenvolvimento da caixa que guarda a placa no Tinkercad.)