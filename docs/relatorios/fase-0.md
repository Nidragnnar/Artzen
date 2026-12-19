# Relatório — Fase 0 (Fundação)

Data: 2026-12-19. Critério da especificação: **a aplicação inicia corretamente em ambiente limpo** — atendido (ver "Verificação").

## Implementado

| Item | Situação |
|---|---|
| Repositório (monorepo, `.gitignore`, `.gitattributes` LF, `.editorconfig`) | feito; remote `origin` configurado, nada commitado |
| Docker Compose: nginx, php-fpm 8.4, worker de fila, Vite, PostgreSQL 17, Redis 7, SeaweedFS (S3), Mailpit | feito |
| Preparação automática na primeira subida: dependências, `.env`, `APP_KEY`, migrations, bucket privado | feito |
| Backend Laravel 13.17: PostgreSQL, Redis (cache/fila/sessão), S3, Mailpit, `pt_BR`, UTC, modo estrito do Eloquent | feito |
| API `/api/v1` + `GET /api/v1/health` (banco, Redis, S3; 200/503; limite de 30/min) | feito |
| Erros da API padronizados `{message, code, errors?}` em pt-BR/en (401, 403, 404, 405, 419, 422, 429, 500 sem vazar detalhes) | feito |
| Sanctum em modo SPA (cookie `HttpOnly` + CSRF), CORS fechado (mesma origem) | configurado; login é Fase 1 |
| OpenAPI (Scramble) em `/docs/api` e `/docs/api.json`, só em ambiente local | feito |
| Frontend: Vue 3, TS 6, Vite 8, Tailwind 4, shadcn-vue, Pinia, Router, TanStack Query, cliente HTTP central, temas escuro/claro com a paleta | feito |
| Tela de status (dados reais da API, skeleton, erro, botão de atualizar, alternância de tema) | feito |
| Testes: Pest, Vitest, Playwright (desktop e celular) | feito |
| Qualidade: Pint, Larastan nível 6, ESLint, Prettier, `vue-tsc` | feito |
| Documentação: README, arquitetura, 6 ADRs | feito |

## Verificação (executada)

Ambiente recriado do zero (`docker compose down -v`, sem `.env`) → `docker compose up -d --build` → tudo saudável em **~30 s** (com imagens já baixadas).

| Verificação | Resultado |
|---|---|
| Pest (backend) | 9 testes, 70 asserções, passando |
| Pint | sem pendências |
| Larastan nível 6 | sem erros |
| Vitest + `vue-tsc` + ESLint + Prettier | 9 testes passando, sem erros |
| Playwright (desktop + celular) | 6 testes passando, com capturas de tela |
| Build de produção do frontend | ok |
| CORS para origem externa | sem cabeçalho de liberação |

## Não verificado / limitações

- **Primeira subida numa máquina sem nada baixado** não foi cronometrada (imagens já estavam em cache).
- **Desempenho do código no disco Z: dentro do Docker**: parece aceitável (API responde em dezenas de ms), mas não foi medido sob uso real de desenvolvimento.
- **Tipos da API gerados do OpenAPI**: adiado; o `openapi-typescript` ainda não aceita TypeScript 6. Tipos escritos à mão em `frontend/src/types/api.ts`.
- **CI (GitHub Actions)**: não criado; depende do seu ok para enviar o repositório.
- **Contraste do roxo `#8B5CF6` com texto branco** (~4,2:1, abaixo de 4,5:1): decidir na Fase 1.
- Numa captura do Playwright em emulação de celular, o botão "Verificar" apareceu acinzentado no tema claro; no navegador comum aparece correto. Não reproduzido.
- `vendor/` e `node_modules/` ficam em volumes do Docker: o editor no Windows não enxerga essas pastas (sem autocompletar de pacotes).
- `npm audit`: 0 vulnerabilidades em dependências de produção; 5 moderadas em ferramenta de teste (`@vue/test-utils` → `glob`).

## Próxima fase

Fase 1 — identidade e autenticação: layout com sidebar, cadastro, login, logout, workspaces e isolamento de dados.
