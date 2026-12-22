#!/usr/bin/env bash
# Publica ou atualiza o Artzen na VPS. Rode na pasta do projeto: ./scripts/publicar.sh
# Opções: --sem-git (não baixa código novo)  --sem-copia (não faz cópia do banco antes)
set -euo pipefail
cd "$(dirname "$0")/.."

ENV_FILE=backend/.env
DC=(docker compose -f compose.prod.yaml --env-file "$ENV_FILE")
GIT=1
COPIA=1
for arg in "$@"; do
    case "$arg" in
        --sem-git) GIT=0 ;;
        --sem-copia) COPIA=0 ;;
        *) echo "Opção desconhecida: $arg" >&2; exit 2 ;;
    esac
done

if [ ! -f "$ENV_FILE" ]; then
    echo "Falta o backend/.env. Copie backend/.env.production.example para backend/.env e preencha (docs/publicar.md)." >&2
    exit 1
fi
if ! grep -q '^APP_ENV=production' "$ENV_FILE"; then
    echo "O backend/.env não está em produção (APP_ENV=production). Nada foi feito." >&2
    exit 1
fi

# Primeira vez: gera a chave do app e a senha do banco, se estiverem vazias
gerar() { tr -dc 'A-Za-z0-9' </dev/urandom | head -c "$1" || true; }
if grep -q '^APP_KEY=$' "$ENV_FILE"; then
    sed -i "s|^APP_KEY=$|APP_KEY=base64:$(head -c 32 /dev/urandom | base64)|" "$ENV_FILE"
    echo "[publicar] APP_KEY gerada"
fi
if grep -q '^DB_PASSWORD=$' "$ENV_FILE"; then
    sed -i "s|^DB_PASSWORD=$|DB_PASSWORD=$(gerar 32)|" "$ENV_FILE"
    echo "[publicar] senha do banco gerada"
fi
chmod 600 "$ENV_FILE"

if [ "$GIT" = 1 ]; then
    echo "[publicar] baixando a versão nova"
    git pull --ff-only
fi

# Já no ar: cópia do banco antes de aplicar mudanças (falhou → não publica)
if [ "$COPIA" = 1 ] && grep -q '^BACKUP_ENABLED=true' "$ENV_FILE" \
    && [ -n "$("${DC[@]}" ps --status running -q php 2>/dev/null)" ]; then
    echo "[publicar] cópia do banco antes de atualizar"
    "${DC[@]}" exec -T php php artisan artzen:backup || {
        echo "A cópia do banco falhou; publicação cancelada. Use --sem-copia para seguir mesmo assim." >&2
        exit 1
    }
fi

echo "[publicar] montando as imagens"
"${DC[@]}" build --pull

echo "[publicar] subindo (migrations rodam sozinhas no serviço php)"
"${DC[@]}" up -d --remove-orphans --wait --wait-timeout 300

docker image prune -f >/dev/null
"${DC[@]}" ps

DOMINIO=$(grep '^APP_DOMAIN=' "$ENV_FILE" | cut -d= -f2-)
echo "[publicar] pronto: https://$DOMINIO"
