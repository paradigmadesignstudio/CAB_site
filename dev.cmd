@echo off
rem Inicia o ambiente de desenvolvimento local (Laravel + fila + Vite) no Windows.
rem Uso: dev            -> sobe tudo na porta 8000
rem      dev 8080       -> muda a porta do servidor PHP
setlocal
cd /d "%~dp0"

set "PORT=%~1"
if "%PORT%"=="" set "PORT=8000"

where php >nul 2>nul
if errorlevel 1 goto :no_php
where npm >nul 2>nul
if errorlevel 1 goto :no_npm

rem Dependencias
if not exist vendor (
    echo ==^> Instalando dependencias do Composer...
    call composer install || goto :fail
)
if not exist node_modules (
    echo ==^> Instalando dependencias do npm...
    call npm install --ignore-scripts || goto :fail
)

rem .env e APP_KEY
if not exist .env (
    echo ==^> Criando .env a partir de .env.example...
    copy .env.example .env >nul
)
findstr /R /C:"^APP_KEY=." .env >nul
if errorlevel 1 (
    echo ==^> Gerando APP_KEY...
    php artisan key:generate || goto :fail
)

rem Banco SQLite + migrations pendentes
findstr /R /C:"^DB_CONNECTION=sqlite" .env >nul
if not errorlevel 1 if not exist database\database.sqlite (
    echo ==^> Criando database\database.sqlite...
    type nul > database\database.sqlite
)
echo ==^> Rodando migrations pendentes...
php artisan migrate --force || goto :fail

rem Remove hot file orfao de execucao anterior do Vite
if exist public\hot del /q public\hot

echo ==^> Servidor: http://127.0.0.1:%PORT%  (Ctrl+C encerra tudo)
call npx concurrently -c "#93c5fd,#c4b5fd,#fdba74" --names server,queue,vite --kill-others "php artisan serve --port=%PORT%" "php artisan queue:listen --tries=1 --timeout=0" "npm run dev"
goto :eof

:no_php
echo PHP nao encontrado no PATH ^(WAMP^).
exit /b 1

:no_npm
echo npm nao encontrado no PATH.
exit /b 1

:fail
echo Falhou. Veja o erro acima.
exit /b 1
