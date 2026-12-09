#!/usr/bin/env bash
# Inicia o ambiente de desenvolvimento local (Laravel + fila + Vite).
# Uso: ./dev.sh            -> sobe tudo
#      PORT=8080 ./dev.sh  -> muda a porta do servidor PHP
set -euo pipefail

cd "$(dirname "$0")"

PORT="${PORT:-8888}"

info() { printf '\033[36m==>\033[0m %s\n' "$1"; }

command -v php >/dev/null || { echo "PHP não encontrado no PATH (WAMP)."; exit 1; }
command -v npm >/dev/null || { echo "npm não encontrado no PATH."; exit 1; }

# Dependências
if [ ! -d vendor ]; then
    info "Instalando dependências do Composer..."
    composer install
fi
if [ ! -d node_modules ]; then
    info "Instalando dependências do npm..."
    npm install --ignore-scripts
fi

# .env e APP_KEY
if [ ! -f .env ]; then
    info "Criando .env a partir de .env.example..."
    cp .env.example .env
fi
if ! grep -qE '^APP_KEY=.+' .env; then
    info "Gerando APP_KEY..."
    php artisan key:generate
fi

# Banco SQLite + migrations pendentes
if grep -qE '^DB_CONNECTION=sqlite' .env && [ ! -f database/database.sqlite ]; then
    info "Criando database/database.sqlite..."
    touch database/database.sqlite
fi
info "Rodando migrations pendentes..."
php artisan migrate --force

# Remove hot file órfão de execução anterior do Vite
rm -f public/hot

info "Servidor: http://127.0.0.1:${PORT}  (Ctrl+C encerra tudo)"
exec npx concurrently \
    -c "#93c5fd,#c4b5fd,#fdba74" \
    --names server,queue,vite \
    --kill-others \
    "php artisan serve --port=${PORT}" \
    "php artisan queue:listen --tries=1 --timeout=0" \
    "npm run dev"
