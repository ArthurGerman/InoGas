
# Inogas

## Sobre o projeto

## Comandos para rodar o projeto

```bash
# Inicialização do container onde está o Mosquitto
docker start "nome/id do container"

# Inicializa o serviço mqqt do laravel
php artisan mqtt:consumir

# Inicia a aplicação
composer run dev (em outro prompt)
```

## Dependências necessárias

- pnpm
- php-mqtt/client
- mosquito-clients

### Comandos de instalação das dependências

```bash
# Instala o pnpm globalmente via npm
npm install -g pnpm

# Instala a biblioteca do composer para cliente mqtt
composer require php-mqtt/client

# Instala o cliente mosquitto
sudo apt install mosquitto-clients