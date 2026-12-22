# Artzen

Plataforma para artistas digitais gerenciarem clientes, comissões, prazos, finanças, arquivos e portfólio.

> Fase atual: **5 — Comercialização** (concluída: planos e limites, teste grátis do Pro, ativação manual de planos, primeiros passos, página inicial e guia em /ajuda). Veja [docs/00-arquitetura-e-plano-fase-0.md](docs/00-arquitetura-e-plano-fase-0.md), as decisões em [docs/adr/](docs/adr/) e os relatórios em [docs/relatorios/](docs/relatorios/).

## Estrutura

| Pasta | Conteúdo |
|---|---|
| `backend/` | API Laravel 13 (PHP 8.4) |
| `frontend/` | SPA Vue 3 + TypeScript + Vite + Tailwind + shadcn-vue |
| `e2e/` | testes ponta a ponta (Playwright) |
| `docker/` | imagens e configurações dos serviços |
| `docs/` | arquitetura e decisões (ADRs) |

## Rodar do zero

Pré-requisito: [Docker Desktop](https://www.docker.com/products/docker-desktop/) (no Windows, com WSL 2).

```powershell
docker compose up -d --build
```

A primeira subida instala as dependências, cria o `.env` do backend, roda as migrations e cria o bucket de arquivos. Pode levar alguns minutos.

Depois abra **http://localhost:8080** e crie uma conta. A tela de status fica em http://localhost:8080/status e mostra o banco, o Redis e o armazenamento respondendo.

| Serviço | Endereço |
|---|---|
| Aplicação | http://localhost:8080 |
| Documentação da API | http://localhost:8080/docs/api |
| E-mails de teste (Mailpit) | http://localhost:8025 |
| PostgreSQL | `localhost:5432` (usuário/senha `artzen`) |

Parar: `docker compose down`. Apagar também os dados locais: `docker compose down -v`.

## Pagamento online (Stripe)

Para cobrar o Pro com cartão, siga [docs/stripe.md](docs/stripe.md): chave de teste no `backend/.env`, `php artisan billing:stripe-setup` e `docker compose --profile stripe up -d stripe` para os webhooks.

## Equipe (plano Studio)

Em **Equipe** (menu da conta), dono e administradores convidam pessoas por e-mail e escolhem papel e permissões. O dono pode passar o estúdio para outra pessoa da equipe (menu "…" → Passar o estúdio). Comissões e tarefas podem ter um responsável da equipe, que recebe aviso por e-mail ([ADR 0015](docs/adr/0015-responsavel-por-tarefas-e-comissoes.md)). Quem participa de mais de um estúdio vê todos juntos em **Todos os estúdios** ([ADR 0016](docs/adr/0016-visao-consolidada.md)). No ambiente local os e-mails ficam no Mailpit: http://localhost:8025. Detalhes no [ADR 0013](docs/adr/0013-equipe-e-permissoes.md).

## Privacidade e dados (LGPD)

Em **Configurações → Privacidade e dados**, a pessoa baixa um ZIP com os próprios dados (montado pela fila, aviso por e-mail) ou exclui a conta com a senha. O serviço `scheduler` apaga os ZIPs vencidos. Detalhes no [ADR 0014](docs/adr/0014-lgpd-exportacao-e-exclusao.md).

Em **Configurações → Conta**, a pessoa troca nome, e-mail (só vale depois de confirmar o novo pelo link) e senha (outros aparelhos saem da conta). O login tem "Esqueci minha senha" e o cadastro envia um link para confirmar o e-mail; no desenvolvimento, todos os e-mails chegam no Mailpit (http://localhost:8025). Detalhes no [ADR 0018](docs/adr/0018-senha-email-e-conta.md).

Termos de uso (`/termos`) e política de privacidade (`/privacidade`) são páginas do servidor e o cadastro exige o aceite, gravado com a versão do texto. **Os textos são rascunho até revisão jurídica**: preencha `LEGAL_NAME`, `LEGAL_DOCUMENT`, `LEGAL_CONTACT` e `LEGAL_FORUM` e só então use `LEGAL_DRAFT=false` ([ADR 0017](docs/adr/0017-termos-e-privacidade.md)).

## Estúdios, planilha, miniaturas e idioma

- Cada pessoa tem 1 estúdio próprio no Free; com o atual no Pro ou Studio, cria outros pelo seletor de estúdios (`PLANS_FREE_OWNED_WORKSPACES`, `PLANS_MAX_OWNED_WORKSPACES`).
- Financeiro → "Exportar planilha" baixa o CSV dos lançamentos do período.
- Imagens grandes ganham miniatura WebP na fila. Para gerar as de imagens já enviadas: `docker compose exec php php artisan files:thumbnails`.
- Interface em português ou inglês (Configurações → Preferências, ou na tela de entrar). Detalhes no [ADR 0019](docs/adr/0019-estudios-reabrir-planilha-miniaturas-ingles.md).

## Ativar um plano manualmente

Sem Stripe (ou para casos especiais, como Pix), depois de receber o pagamento:

```powershell
docker compose exec php php artisan plans:set <slug-do-estudio> pro --months=1 --ref="pix 20/12"
```

Use `free` no lugar de `pro` para encerrar. O teste grátis de 14 dias o próprio artista inicia em Plano e uso.

## Colocar no ar

Produção numa VPS com Docker e HTTPS automático: passo a passo em [docs/publicar.md](docs/publicar.md) ([ADR 0020](docs/adr/0020-producao-vps-docker.md)). Resumo: `scripts/preparar-servidor.sh` uma vez no servidor, `backend/.env` a partir de `backend/.env.production.example`, e `./scripts/publicar.sh` para publicar e atualizar. Cópia diária do banco com `artzen:backup`.

## Testes e qualidade

```powershell
# Backend (Pest, banco artzen_test separado)
docker compose exec php php artisan test

# Backend: formatação e análise estática
docker compose exec php vendor/bin/pint --test
docker compose exec php vendor/bin/phpstan analyse

# Frontend: tipagem, lint e testes (Vitest)
docker compose exec vite npm run check

# Ponta a ponta (com o ambiente rodando)
cd e2e; npm install; npm run install-browsers; npm test
```
