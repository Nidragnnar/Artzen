# ArtistHub — Arquitetura, conflitos técnicos e plano da Fase 0

> Status: **aprovada em 2026-12-19** (Laravel 13, tudo em Docker, pastas padrão por domínio, portfólio renderizado pelo servidor). Decisões registradas em `docs/adr/`.
> Data: 2026-12-19. Base: "ArtistHub — Master Product & Development Specification".

---

## 0. Situação atual da máquina de desenvolvimento

Verificado em 2026-12-19:

| Item | Estado |
|---|---|
| Pasta `Z:\Artzen` | vazia, sem repositório git |
| Disco Z: | local (NTFS), não é unidade de rede |
| Docker / Docker Desktop | **ausente** |
| WSL | instalado, **sem distribuição** |
| PHP | **ausente** (o Composer está instalado, mas sem PHP no PATH) |
| Node | v24.22.0 |
| npm | presente; pnpm ausente |
| Git | 2.56 |
| RAM | ~16 GB (suficiente para Docker + 6 contêineres) |

Consequência: antes de qualquer código, é preciso instalar Docker Desktop (com WSL 2). Isso é passo do usuário (instalador com permissão de administrador e reinício).

---

## 1. Arquitetura definitiva

### 1.1 Visão geral

```
                ┌──────────────────────────── Navegador ────────────────────────────┐
                │  SPA Vue 3 (app autenticado)      Portfólio público / Portal cliente│
                └───────────────┬───────────────────────────────┬────────────────────┘
                                │ mesma origem (proxy)          │
                ┌───────────────▼───────────────────────────────▼────────────────────┐
                │ Nginx (dev: Vite proxy)  →  /api/*, /sanctum/*  → Laravel           │
                │                          →  demais rotas        → SPA               │
                └───────────────┬────────────────────────────────────────────────────┘
                                │
                ┌───────────────▼──────────────┐     ┌─────────────┐  ┌──────────────┐
                │ Laravel (monólito modular)   │────▶│ PostgreSQL  │  │ Redis        │
                │ API REST /api/v1             │     └─────────────┘  │ cache, filas,│
                │ Sanctum (cookie de sessão)   │────────────────────▶ │ rate limit,  │
                │ Policies + escopo workspace  │                      │ sessões      │
                └───────┬──────────────┬───────┘                      └──────────────┘
                        │              │
                ┌───────▼─────┐  ┌─────▼────────┐
                │ Worker fila │  │ S3 (SeaweedFS em │
                │ (queue:work)│  │ dev)         │
                └─────────────┘  └──────────────┘
```

- **Monólito modular**: um backend Laravel e um frontend Vue, no mesmo repositório (monorepo), com separação por domínio dentro de cada um.
- **API REST versionada** em `/api/v1`, JSON, respostas com envelope consistente.
- **Frontend e API na mesma origem** (em dev via proxy do Vite; em produção via Nginx ou subdomínios do mesmo site). Isso elimina CORS e permite o modo SPA do Sanctum com cookie `HttpOnly` — mais seguro que guardar token em `localStorage`.

### 1.2 Backend (Laravel)

Camadas por requisição:

```
Rota → Middleware (auth, workspace, throttle) → Controller (fino)
     → FormRequest (validação + whitelist de campos)
     → Policy (autorização)
     → Action (um caso de uso: CreateCommission, ChangeCommissionStatus…)
         → Services (lógica reutilizável: CommissionStatusMachine, MoneyFormatter, PlanLimits)
         → Models (Eloquent, com escopo de workspace)
     → API Resource (formato de saída)
```

Regras:
- Controller não contém regra de negócio; chama uma Action.
- **Action** = um caso de uso com transação de banco. **Service** = lógica compartilhada sem estado de requisição. Sem repositórios genéricos por cima do Eloquent (abstração desnecessária).
- **DTOs** só onde a Action recebe dados de mais de uma origem (ex.: requisição + sistema). Para casos simples, a Action recebe `$request->validated()`.
- **Enums PHP** para status, prioridades, moedas, tipos de transação.

### 1.3 Multi-tenant (isolamento por workspace)

Modelo: **banco único, coluna `workspace_id`** em toda tabela de domínio.

Três camadas de defesa (não depender de uma só):

1. **Middleware `ResolveWorkspace`**: lê o cabeçalho `X-Workspace-Id`, confere se o usuário é membro em `workspace_members`, e guarda o workspace num objeto `CurrentWorkspace` (singleton da requisição). Sem membro → 403. Sem cabeçalho → usa o workspace padrão do usuário.
2. **Trait `BelongsToWorkspace`** nos models: escopo global que filtra por `CurrentWorkspace` e preenche `workspace_id` automaticamente ao criar. O frontend **nunca** envia `workspace_id` no corpo.
3. **Policies**: toda operação confere `$model->workspace_id === CurrentWorkspace::id()` e o papel do membro.

Além disso:
- Route model binding resolve IDs **dentro do escopo**: ID de outro workspace retorna **404** (não 403, para não confirmar existência — proteção contra IDOR).
- Validações `exists:` em Form Requests também filtram pelo workspace (ex.: `client_id` precisa ser cliente do mesmo workspace).
- Jobs de fila recebem o `workspace_id` explicitamente (escopo global não existe fora da requisição).
- Suite de testes dedicada: "usuário A não lê/edita/apaga nada do workspace B", para todo recurso.

### 1.4 Frontend (Vue)

- **Estado do servidor → TanStack Query** (cache, revalidação, estados de carregamento → skeletons). Recomendo usar desde o início em todos os dados da API, não "quando necessário", para não ter dois padrões convivendo.
- **Estado do cliente → Pinia**: sessão/usuário, workspace atual, preferências (tema, sidebar recolhida, idioma).
- **Camada `services/`**: cliente HTTP único (axios) com interceptores: CSRF, `X-Workspace-Id`, tratamento central de 401/403/422/429.
- **`features/<módulo>/`** contém páginas, componentes, composables e chamadas de API do módulo. `components/ui` só recebe componentes do shadcn-vue; `components/shared` recebe componentes próprios reutilizáveis (EmptyState, MoneyDisplay, StatusBadge…).
- **Tipos**: gerados a partir do OpenAPI do backend (`openapi-typescript`) para não divergir manualmente.
- **Tema**: tokens em variáveis CSS (paleta da especificação) com dark como padrão e light disponível desde a Fase 1.
- **i18n**: `vue-i18n` desde a Fase 1, com `pt-BR` como único idioma preenchido; chaves estruturadas para receber `en` depois.

### 1.5 Arquivos

- Disco S3 (SeaweedFS em dev, qualquer S3 compatível em produção). Bucket **privado**.
- Upload passa pelo backend (validação de tamanho, extensão e **conteúdo real** — magic bytes), depois vai ao S3.
- Download/preview por **URL assinada temporária** (ex.: 5 min) gerada após checar a Policy. Nenhuma URL pública permanente para arquivos privados.
- Portfólio público usa um caminho separado de arquivos marcados como públicos (pode ter URL estável/CDN).

### 1.6 Autenticação

- Sanctum **modo SPA** (cookie de sessão + CSRF), sessões no Redis.
- Endpoints `POST /api/v1/auth/register|login|logout` como a especificação pede, dentro do grupo stateful.
- Tokens pessoais do Sanctum ficam reservados para uso futuro (app móvel, integrações).
- Rate limiting: login/registro (por IP e por e-mail), API geral (por usuário), uploads, links do portal.

---

## 2. Conflitos técnicos e pontos que precisam de decisão

Marcados com ⚠️ os que **mudam o plano** e precisam da sua resposta.

### ⚠️ 2.1 Laravel 12 está no fim do suporte
A política oficial do Laravel: 18 meses de correções e 2 anos de correções de segurança. O Laravel 12 saiu em 24/02/2025: correções de bugs terminaram em 13/08/2026 e **correções de segurança terminam em 24/02/2027** — daqui a ~2 meses. O Laravel 13 saiu no 1º trimestre de 2026 (segurança até 2028) e exige PHP 8.3+, o que é compatível com a especificação.
**Recomendação:** usar **Laravel 13** com PHP 8.4. Começar um produto comercial numa versão que perde suporte de segurança antes do lançamento é dívida imediata. Se você preferir manter o 12 por exigência rígida, será preciso migrar logo no início.
*(Estimativa: data exata do lançamento do 13 veio de uma única fonte de terceiros; a tabela oficial indica "Q1 2026".)*

### ⚠️ 2.2 Docker no Windows sem WSL configurado
- Docker Desktop precisa ser instalado (com backend WSL 2).
- Montar o código de um disco Windows (`Z:`) dentro de contêineres Linux é **lento** (PHP fica sensivelmente mais lento; o Vite precisa de *polling* para detectar alterações).
- Opções:
  - **A (recomendada para o critério "ambiente limpo")**: tudo em Docker Compose; código em `Z:\Artzen`; Vite com `usePolling`; OPcache ajustado. Mais lento, mas um único comando sobe tudo, e é o que um amigo/colaborador usaria.
  - **B**: código dentro do sistema de arquivos do WSL (`\\wsl$\Ubuntu\home\...`). Rápido, mas o projeto sai do `Z:`.
  - **C (híbrida)**: Postgres/Redis/SeaweedFS/Mailpit em Docker; PHP e Node nativos no Windows. Mais rápido no dia a dia, mas exige instalar PHP 8.4 + extensões no Windows e foge do "ambiente limpo".
  Proposta: **A** como padrão oficial; se ficar lento demais no seu PC, migramos para B.

### ⚠️ 2.3 Estrutura de pastas do backend duplica conceitos
A especificação lista ao mesmo tempo `app/Actions`, `app/Services`, `app/Models`, `app/Policies` **e** `app/Modules`. Ter os dois estilos gera dúvida sobre onde cada coisa mora.
**Recomendação:** manter as pastas padrão do Laravel (descoberta automática de Policies, comandos `make:*`, familiaridade) **agrupadas por domínio em subpastas** (`app/Actions/Commissions/…`, `app/Http/Controllers/Api/V1/…`) e **não criar `app/Modules`**. Se depois um domínio crescer demais, extraímos.

### ⚠️ 2.4 Portfólio público em SPA tem SEO e prévias de link ruins
Uma SPA Vue pura entrega HTML vazio: Google indexa mal e links compartilhados no Discord/Twitter **não mostram imagem nem título** — péssimo para artistas divulgando trabalho.
Opções (decisão só na Fase 4, mas afeta a arquitetura):
- **A (recomendada)**: Laravel serve `/@slug` com HTML renderizado no servidor (Blade leve + Tailwind, mesma paleta), rápido e com meta tags Open Graph. Portal do cliente continua na SPA (não precisa de SEO).
- B: SPA + Laravel injeta só as meta tags no `index.html` para `/@slug` (resolve as prévias, SEO segue fraco).
- C: adicionar Nuxt/SSR — foge da stack definida.

### 2.5 Dois fluxos de status: comissão × tarefa
Comissão tem 9 status (Inquiry → Delivered); a Work Queue tem 5 colunas (Backlog → Done) para **tarefas**. Proposta: são **independentes**. Uma comissão pode ter várias tarefas; mover tarefa **não** muda a comissão automaticamente (no máximo, sugerir: "todas as tarefas concluídas — mover comissão para Review?"). Mesmo espírito da regra "pagamento ≠ andamento".

### 2.6 Pagamentos: uma única fonte de verdade
"Registrar pagamento parcial/completo" (Comissões) e "Receitas" (Finance) são a **mesma coisa**. Proposta: tabela única `transactions`, com `commission_id` opcional. Situação de pagamento da comissão é **calculada** (soma de receitas recebidas vs. preço), não armazenada em duplicidade. "Pago" nunca muda o status de trabalho.

### 2.7 Moedas BRL e USD sem conversão
- Valores em centavos (`bigint`) + `currency` (`char(3)`).
- Transação vinculada a comissão deve ter **a mesma moeda** da comissão (validação).
- Dashboard e relatórios mostram **totais separados por moeda**, nunca somados (sem cotação confiável, conforme a especificação).

### 2.8 Lista de migrations × desenvolvimento em fases
A seção 14 pede migrations de `plans` e `subscriptions`, mas a regra 16 proíbe implementar o futuro antes da hora. Proposta: o **modelo completo fica documentado agora**; cada migration é criada na fase que a usa (planos/assinaturas só na Fase 5).

### 2.9 Tabelas que faltam na lista da especificação
Necessárias para os módulos descritos:
- `activity_logs` — "histórico de atividades" do cliente/comissão **e** "logs de auditoria" (uma tabela só, não duas).
- `commission_share_links` — tokens do portal do cliente (hash do token, expiração, revogação).
- `portfolio_profiles` — slug `@nome`, bio, banner, avatar, redes sociais.
- `tags` + `taggables` — tags de arquivos e portfólio.
- Tabelas padrão do Laravel: `sessions`, `cache`, `jobs`, `failed_jobs`, `password_reset_tokens`, `personal_access_tokens`.
- Futuro (Studio): `workspace_invitations`.

### 2.10 Identificadores: UUID v7 como chave primária
Em vez de `bigint` interno + coluna pública, usar **UUID v7 como chave primária** (tipo nativo `uuid` do Postgres, 16 bytes, ordenável por tempo — a trait `HasUuids` do Laravel já gera v7). Evita duas colunas de ID, não expõe contagem de registros e mantém índices eficientes. ULID em Postgres seria `char(26)`, maior e mais lento.

### 2.11 Cancelar × arquivar × excluir comissão
Três coisas diferentes: **cancelar** = status `cancelled` (aparece no histórico); **arquivar** = `archived_at` (some das listas ativas, preservada); **excluir** = soft delete (some de tudo; remoção definitiva por política de retenção/LGPD).

### 2.12 Validação de PSD e outros formatos
O MIME de PSD costuma vir como `application/octet-stream`. Validação proposta: extensão permitida **+** assinatura binária (PSD começa com `8BPS`, PNG com `\x89PNG`, ZIP com `PK\x03\x04`, etc.) **+** limite de tamanho por plano. ZIPs não são extraídos no servidor (evita zip bomb).

### 2.13 Kanban: ordenação
Coluna `position` numérica com espaçamento (ex.: 1000, 2000…); ao soltar entre dois cartões usa o ponto médio; reindexa a coluna quando os espaços acabam. Atualização otimista no frontend com rollback se a API falhar.

### 2.14 Datas e fuso horário
Timestamps em UTC. Prazos (`due_date`) como **data** + fuso do workspace (padrão `America/Sao_Paulo`) para calcular "atrasado" corretamente.

### 2.15 Pinia × TanStack Query
Ver 1.4: separar estritamente estado do servidor (Query) e estado do cliente (Pinia), para não duplicar cache.

### 2.16 Ferramentas não listadas que serão necessárias
`vue-i18n` (pt-BR/en), `vee-validate` + `zod` (formulários do shadcn-vue), `dedoc/scramble` (OpenAPI automático), `openapi-typescript` (tipos), Mailpit (e-mails em dev), Larastan (análise estática). Listadas na seção 5.

---

## 3. Modelo inicial de dados

Convenções: PK `id uuid` (v7); `workspace_id uuid` com FK e índice em toda tabela de domínio; `created_at/updated_at`; `deleted_at` onde indicado; dinheiro em `bigint` (centavos) + `currency char(3)`; enums como `varchar` + `CHECK` (mais fácil de evoluir que tipo enum do Postgres).

### 3.1 Identidade e workspaces (Fase 1)

**users** — `id`, `name`, `email` (único, case-insensitive via `citext` ou índice em `lower(email)`), `password` (bcrypt/argon2), `locale` (pt-BR), `timezone`, `email_verified_at`, `last_workspace_id` (nullable), timestamps, `deleted_at`.

**workspaces** — `id`, `name`, `slug` (único), `owner_id → users`, `default_currency` (BRL/USD), `timezone`, timestamps, `deleted_at`.

**workspace_members** — `id`, `workspace_id`, `user_id`, `role` (`owner|admin|member`), timestamps. Único `(workspace_id, user_id)`.

### 3.2 Operação (Fase 2)

**clients** — `id`, `workspace_id`, `name`, `email` (nullable), `username`, `contact_platform` (`discord|x|instagram|email|vgen|kofi|fiverr|other`), `phone` (nullable), `notes` (privadas), timestamps, `deleted_at`. Índices: `(workspace_id, name)`, `(workspace_id, email)`. "Data de cadastro" = `created_at`.

**commissions** — `id`, `workspace_id`, `client_id`, `title`, `description`, `category`, `price_amount` (bigint), `currency`, `due_date` (date, nullable), `priority` (`low|normal|high|urgent`), `status` (9 valores), `internal_notes`, `references` (jsonb: links), `archived_at`, `status_changed_at`, timestamps, `deleted_at`. Índices: `(workspace_id, status)`, `(workspace_id, due_date)`, `(workspace_id, client_id)`.

**commission_updates** — `id`, `workspace_id`, `commission_id`, `author_id → users`, `body`, `type` (`note|progress|status_change`), `progress_percent` (nullable), `visible_to_client` (bool, padrão false), timestamps.

**tasks** — `id`, `workspace_id`, `commission_id` (nullable), `title`, `description`, `column` (`backlog|todo|in_progress|review|done`), `position` (numeric), `priority`, `due_date`, `completed_at`, timestamps, `deleted_at`. Índice `(workspace_id, column, position)`.

**task_subtasks** — `id`, `task_id`, `title`, `is_done`, `position`, timestamps. (`workspace_id` herdado via `task`; incluído também para escopo direto.)

**activity_logs** — `id`, `workspace_id`, `actor_id` (nullable), `subject_type`, `subject_id`, `event` (ex.: `commission.status_changed`), `properties` (jsonb: antes/depois), `ip`, `created_at`. Índices `(workspace_id, subject_type, subject_id)`, `(workspace_id, created_at)`.

Máquina de status da comissão (transições permitidas — proposta, a validar):

```
inquiry ──▶ quotation ──▶ awaiting_payment ──▶ accepted ──▶ in_progress ──▶ review ──▶ completed ──▶ delivered
   │            │              │                  │             ▲  │            │
   │            └──────────────┴──▶ accepted      │             └──┴── review ↔ in_progress (revisões)
   └─ qualquer status anterior a "delivered" ──▶ cancelled
```
- `quotation → accepted` direto permitido (artista que cobra depois).
- `delivered` e `cancelled` são finais (reabrir = ação explícita registrada no log).

### 3.3 Financeiro e arquivos (Fase 3)

**transactions** — `id`, `workspace_id`, `commission_id` (nullable), `client_id` (nullable), `type` (`income|expense`), `status` (`pending|received|cancelled` — para despesas: `pending|paid|cancelled`), `description`, `amount` (bigint > 0), `currency`, `occurred_on` (date), `category` (nullable), timestamps, `deleted_at`. Índices `(workspace_id, occurred_on)`, `(workspace_id, commission_id)`.

**files** — `id`, `workspace_id`, `uploaded_by`, `commission_id` (nullable), `client_id` (nullable), `disk`, `path`, `original_name`, `mime`, `extension`, `size_bytes`, `checksum_sha256`, `width/height` (imagens), `visibility` (`private|client|public`), timestamps, `deleted_at`.

**tags** — `id`, `workspace_id`, `name`, `slug`; **taggables** — `tag_id`, `taggable_type`, `taggable_id`.

**notifications** — padrão do Laravel (`id uuid`, `type`, `notifiable_*`, `data jsonb`, `read_at`).

### 3.4 Portfólio e portal (Fase 4)

**portfolio_profiles** — `id`, `workspace_id` (único), `slug` (único, para `@slug`), `display_name`, `bio`, `avatar_file_id`, `banner_file_id`, `social_links` (jsonb), `is_published`, timestamps.

**portfolio_items** — `id`, `workspace_id`, `title`, `description`, `category`, `is_featured`, `is_public`, `position`, `cover_file_id`, timestamps, `deleted_at`. Imagens adicionais por pivot `portfolio_item_files`.

**commission_share_links** — `id`, `workspace_id`, `commission_id`, `token_hash` (sha256; o token em claro só aparece uma vez ao criar), `expires_at`, `revoked_at`, `last_accessed_at`, timestamps.

### 3.5 Comercialização (Fase 5)

**plans** — `id`, `code` (`free|pro|studio`), `name`, `price_amount`, `currency`, `interval`, `limits` (jsonb: `max_active_commissions`, `max_clients`, `storage_bytes`, `max_members`, `features[]`), `is_active`.
**subscriptions** — `id`, `workspace_id`, `plan_id`, `status`, `provider` (nullable), `provider_ref`, `current_period_end`, timestamps.
Até a Fase 5, o limite usa um plano padrão em `config/plans.php` (configurável, como pede a especificação).

---

## 4. Estrutura do repositório

```
artisthub/
├─ backend/                      # Laravel 13
│  ├─ app/
│  │  ├─ Actions/<Domínio>/      # casos de uso (CreateClient, ChangeCommissionStatus…)
│  │  ├─ DTOs/
│  │  ├─ Enums/
│  │  ├─ Http/
│  │  │  ├─ Controllers/Api/V1/
│  │  │  ├─ Middleware/          # ResolveWorkspace…
│  │  │  ├─ Requests/<Domínio>/
│  │  │  └─ Resources/
│  │  ├─ Models/                 # + Concerns/BelongsToWorkspace.php
│  │  ├─ Policies/
│  │  ├─ Services/
│  │  └─ Support/                # CurrentWorkspace, Money, respostas da API
│  ├─ database/{migrations,seeders,factories}/
│  ├─ routes/api.php             # prefixo /api/v1
│  └─ tests/{Feature,Unit}/      # Pest
├─ frontend/                     # Vue 3 + Vite (estrutura da especificação, seção 18)
│  └─ src/{assets,components/{ui,layout,shared},composables,features/*,layouts,router,services,stores,types,utils,i18n}
├─ e2e/                          # Playwright (separado: testa o sistema inteiro)
├─ docker/                       # Dockerfiles e configs (php, nginx)
├─ docs/
│  ├─ adr/                       # decisões arquiteturais (1 arquivo por decisão)
│  └─ 00-arquitetura-e-plano-fase-0.md
├─ compose.yaml
├─ Makefile ou scripts/          # atalhos: up, down, test, lint, fresh
├─ .editorconfig
├─ .env.example
└─ README.md                     # como rodar do zero
```

---

## 5. Dependências

Versões fixadas no momento da instalação (lockfiles commitados). Lista do que entra **em cada fase**, para não instalar o futuro antes.

### Backend (Composer)
| Pacote | Fase | Uso |
|---|---|---|
| `laravel/framework` 13 (ou 12, ver 2.1) | 0 | framework |
| `laravel/sanctum` | 0 | autenticação SPA |
| `predis/predis` ou extensão `phpredis` (preferida) | 0 | Redis |
| `league/flysystem-aws-s3-v3` | 0 | disco S3/SeaweedFS |
| `dedoc/scramble` | 0 | OpenAPI gerado do código |
| dev: `pestphp/pest`, `pest-plugin-laravel` | 0 | testes |
| dev: `laravel/pint` | 0 | formatação |
| dev: `larastan/larastan` | 0 | análise estática |
| `intervention/image` | 3 | dimensões/miniaturas |

Extensões PHP na imagem: `pdo_pgsql`, `redis`, `intl`, `bcmath`, `gd` (ou `imagick`), `zip`, `opcache`, `pcntl`.

### Frontend (npm)
| Pacote | Fase | Uso |
|---|---|---|
| `vue`, `vue-router`, `pinia` | 0 | base |
| `typescript`, `vite`, `@vitejs/plugin-vue`, `vue-tsc` | 0 | build/tipagem |
| `tailwindcss` v4 + `@tailwindcss/vite` | 0 | estilos |
| `shadcn-vue` (CLI) + `reka-ui`, `class-variance-authority`, `clsx`, `tailwind-merge` | 0/1 | componentes |
| `lucide-vue-next` | 0 | ícones |
| `@tanstack/vue-query` | 0 | estado do servidor |
| `axios` | 0 | HTTP (CSRF/cookies simples) |
| `vue-i18n` | 1 | idiomas |
| `vee-validate`, `@vee-validate/zod`, `zod` | 1 | formulários |
| `vue-sonner` | 1 | toasts |
| `@vueuse/core` | 1 | utilitários |
| `openapi-typescript` (dev) | 0 | tipos da API |
| `vitest`, `@vue/test-utils`, `jsdom` (dev) | 0 | testes unitários |
| `eslint` + `@vue/eslint-config-typescript`, `prettier` (dev) | 0 | lint/formatação |
| `@playwright/test` (em `e2e/`) | 0 | testes E2E |
| gráficos (ex.: `unovis` via shadcn-vue charts) | 2 | dashboard |
| drag & drop (ex.: `vue-draggable-plus`) | 2 | kanban |
| calendário (a definir) | 2 | Work Queue |

### Infra (Docker)
`php:8.4-fpm` (imagem própria), `nginx`, `postgres:17`, `redis:7`, `seaweedfs`, `mailpit`, `node:24` (Vite em dev).

---

## 6. Ambiente de desenvolvimento

### Pré-requisitos (passo do usuário)
1. Instalar **Docker Desktop** para Windows com backend WSL 2 (reinício necessário).
2. Git e Node já estão instalados. PHP local **não** é necessário (roda no contêiner).

### Serviços do `compose.yaml`
| Serviço | Porta local | Função |
|---|---|---|
| `nginx` | 8080 | entrada única: `/api` e `/sanctum` → PHP; resto → Vite |
| `php` | — | Laravel (php-fpm) |
| `queue` | — | `php artisan queue:work` |
| `vite` | 5173 | dev server com HMR (polling) |
| `postgres` | 5432 | banco `artisthub` e banco `artisthub_test` |
| `redis` | 6379 | cache, filas, sessões, rate limit |
| `seaweedfs` | 9000/9001 | S3 local + console |
| `mailpit` | 8025 | caixa de e-mails de teste |

Acesso: `http://localhost:8080`. Volumes nomeados para Postgres, Redis, SeaweedFS e `vendor`/`node_modules` (evita lentidão do disco Windows nessas pastas).

### Comandos padrão (via scripts)
- `up` — sobe tudo; na primeira vez instala dependências, gera `APP_KEY`, roda migrations e cria o bucket.
- `test` — Pest + Vitest; `test:e2e` — Playwright.
- `lint` — Pint, Larastan, ESLint, Prettier, `vue-tsc`.
- `fresh` — recria o banco de dev com seeders.

Banco de testes separado; testes nunca tocam no banco de dev (seus dados ficam seguros).

---

## 7. Plano detalhado da Fase 0 — Fundação

Critério de conclusão (da especificação): **a aplicação inicia corretamente em ambiente limpo.**

| # | Etapa | Entregável | Como verificar |
|---|---|---|---|
| 0.1 | Pré-requisitos | Docker Desktop instalado por você | `docker compose version` responde |
| 0.2 | Repositório | `git init`, `.gitignore`, `.editorconfig`, `.gitattributes` (LF), README inicial, `docs/adr/` com as decisões aprovadas | estrutura da seção 4 criada |
| 0.3 | Imagem PHP | `docker/php/Dockerfile` (PHP 8.4 + extensões), `docker/nginx/default.conf` | `docker compose build` sem erros |
| 0.4 | Compose | `compose.yaml` com os 8 serviços, healthchecks, volumes nomeados, `.env.example` | `docker compose up` deixa todos *healthy* |
| 0.5 | Backend | Laravel instalado em `backend/`, configurado para Postgres, Redis (cache/fila/sessão), S3/SeaweedFS, Mailpit; idioma pt-BR; fuso UTC | `php artisan migrate` funciona; `php artisan about` mostra drivers corretos |
| 0.6 | API base | `routes/api.php` com prefixo `/api/v1`; `GET /api/v1/health` (verifica banco, Redis e S3); formato padrão de resposta e de erro (handler central: 401/403/404/422/429/500 em JSON) | teste Pest do health e de cada formato de erro |
| 0.7 | Sanctum | Instalado em modo SPA (stateful em `localhost:8080`), CSRF configurado. Endpoints de login **não** entram aqui (Fase 1) | `GET /sanctum/csrf-cookie` retorna cookie |
| 0.8 | OpenAPI | Scramble expondo `/docs/api` (só em dev) e `openapi.json` | página abre com o endpoint de health |
| 0.9 | Frontend | Vite + Vue 3 + TS + Tailwind v4 + shadcn-vue inicializado + Lucide + Pinia + Router + Vue Query; tokens de cor da paleta em CSS; página inicial que chama `/api/v1/health` e mostra o estado real de cada serviço | abrir `localhost:8080` e ver os 3 serviços "ok" vindos da API |
| 0.10 | Cliente HTTP | `services/http.ts` com CSRF, credenciais, tratamento central de erros; tipos gerados do OpenAPI | Vitest do cliente HTTP |
| 0.11 | Testes | Pest (backend, banco de teste separado), Vitest (frontend), Playwright (abre a página e confere o health) | `test` e `test:e2e` passam |
| 0.12 | Lint/formatação | Pint, Larastan (nível inicial 6), ESLint, Prettier, `vue-tsc --noEmit` | `lint` sem erros |
| 0.13 | CI (opcional, recomendado) | GitHub Actions rodando lint + testes em cada push | só ativado após seu ok de criar o repositório remoto |
| 0.14 | Documentação | README "do zero ao rodando", ADRs (stack, multi-tenant, auth, IDs, dinheiro), convenções de código | seguir o README numa pasta clonada do zero |
| 0.15 | Verificação final | Apagar volumes, clonar em pasta nova, `up` do zero, rodar testes, capturas de tela | relatório da fase com o que foi testado e o que não foi |

**Fora da Fase 0** (de propósito): login/cadastro, layout com sidebar, workspaces, qualquer módulo de negócio. A única tela da Fase 0 é a de status do sistema — é funcional (dados reais da API), não decorativa.

Estimativa grosseira (não medida): a Fase 0 é de 1 a 2 sessões de trabalho, depois do Docker instalado. O maior risco é desempenho do Docker com o código no disco `Z:` (ver 2.2).

---

## 8. Decisões que preciso de você antes de começar

1. **Laravel 13 em vez de 12?** (2.1) — recomendo 13.
2. **Ambiente**: tudo em Docker com código em `Z:\Artzen` (opção A)? (2.2)
3. **Pastas do backend**: padrão do Laravel agrupado por domínio, sem `app/Modules`? (2.3)
4. **Portfólio público** renderizado pelo servidor (Blade) — decisão final na Fase 4, mas registrar agora? (2.4)
5. **Transições de status da comissão** (3.2) — o diagrama está de acordo com o fluxo real de um artista?
6. **Monorepo** com `backend/`, `frontend/` e `e2e/` num só repositório git?
7. Os demais pontos (2.5–2.16) seguem as recomendações, a menos que você discorde.

---

### Fontes consultadas
- [Laravel 12 — Release Notes (tabela de suporte)](https://laravel.com/docs/12.x/releases)
- [Laravel — Release Notes (master)](https://laravel.com/framework/docs/master/releases)
- [TuxCare — Laravel Security Best Practices (2026)](https://tuxcare.com/blog/laravel-security/)
