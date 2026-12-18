@echo off
cd /d "%~dp0"

docker compose up -d

if errorlevel 1 (
    echo Nao foi possivel iniciar o Cantinho Gestao.
    echo Verifique se o Docker Desktop esta aberto.
    pause
    exit /b 1
)

timeout /t 8 /nobreak >nul
start "" http://localhost:8050
