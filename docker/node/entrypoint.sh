#!/bin/sh
# Reinstala dependências do frontend quando o package-lock.json muda.
set -e
cd /app/frontend

lock_hash=$(sha1sum package-lock.json | cut -d' ' -f1)
if [ ! -f node_modules/.lockhash ] || [ "$(cat node_modules/.lockhash)" != "$lock_hash" ]; then
    echo "[vite] npm ci"
    npm ci --no-audit --no-fund
    echo "$lock_hash" > node_modules/.lockhash
fi

exec "$@"
