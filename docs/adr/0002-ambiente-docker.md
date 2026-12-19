# ADR 0002 — Ambiente de desenvolvimento em Docker

- Status: aceita (2026-12-19)

## Contexto
Desenvolvimento em Windows. O critério da Fase 0 é "inicia corretamente em ambiente limpo".
Código montado de um disco Windows dentro de contêiner Linux é mais lento.

## Decisão
- Tudo roda em Docker Compose: nginx, php-fpm, worker de fila, Vite, PostgreSQL, Redis, SeaweedFS (S3), Mailpit.
- S3 local com **SeaweedFS** em vez de MinIO: o MinIO parou de publicar imagens Docker da edição comunitária em outubro de 2025 e o repositório entrou em modo de manutenção. Em produção, qualquer S3 gerenciado.
- Entrada única em `http://localhost:8080`: `/api`, `/sanctum`, `/docs` → Laravel; resto → Vite.
- `vendor/` e `node_modules/` ficam em volumes nomeados (fora do disco Windows).
- Vite com `usePolling` para detectar alterações vindas do Windows.
- Testes usam o banco `artisthub_test`, nunca o de desenvolvimento.

## Consequências
- Não é preciso instalar PHP no Windows.
- Se o desempenho ficar ruim, a alternativa é mover o código para o sistema de arquivos do WSL.
