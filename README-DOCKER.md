# Cantinho Gestão com Docker

## Primeira instalação

1. Instale e abra o Docker Desktop.
2. Copie `.env.docker.example` para `.env.docker`.
3. Na pasta do projeto, execute:

```powershell
docker compose build
```

4. Gere uma chave do Laravel:

```powershell
docker compose run --rm app php artisan key:generate --show
```

5. Copie o valor exibido para `APP_KEY` dentro de `.env.docker`.
6. Inicie:

```powershell
docker compose up -d
```

7. Acesse `http://localhost:8050`.

As migrations são executadas automaticamente na inicialização.

## Uso diário

Também é possível clicar duas vezes em `iniciar-cantinho.bat`.

Para parar, use `parar-cantinho.bat` ou:

```powershell
docker compose down
```

Os dados ficam persistidos nos volumes do Docker.

## Acesso pela rede

No computador servidor, execute `ipconfig` e descubra o IPv4. Nos outros computadores, abra:

```text
http://IP_DO_SERVIDOR:8050
```

Exemplo: `http://192.168.0.100:8050`.

Se necessário, libere a porta 8050 no firewall do Windows, executando o PowerShell como administrador:

```powershell
New-NetFirewallRule -DisplayName "Cantinho Gestao - Porta 8050" -Direction Inbound -Protocol TCP -LocalPort 8050 -Action Allow
```

## Comandos úteis

```powershell
docker compose ps
docker compose logs -f app
docker compose up -d --build
```

Esta configuração cria um banco PostgreSQL novo. Para levar os dados atuais, é necessário fazer backup e restauração do banco existente.
