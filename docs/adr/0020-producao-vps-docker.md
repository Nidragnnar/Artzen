# ADR 0020 — Produção numa VPS com Docker

Status: aceita (preparada em 2026-12-21; ainda não publicada num servidor real)

## Contexto

O Artzen só rodava no modo de desenvolvimento (código montado do Windows, Vite, Mailpit, SeaweedFS). O dono do produto escolheu uma VPS com Docker em vez de plataforma gerenciada: mais barato e parecido com o ambiente local.

## Decisões

1. **Imagens próprias de produção** (`docker/prod/`): PHP-FPM com código e dependências dentro da imagem (sem dependências de desenvolvimento, OPcache sem conferir arquivos), e Nginx com a SPA já compilada. Nada é montado do servidor além do `backend/.env` (somente leitura) e do volume de `storage` (logs). O `.dockerignore` impede que `.env`, `vendor`, `node_modules` e caches locais entrem nas imagens.
2. **Caddy na frente** (`docker/prod/Caddyfile`) faz o HTTPS com certificado do Let's Encrypt, renovado sozinho, redireciona `www` e põe os cabeçalhos de segurança (HSTS, nosniff, X-Frame-Options, Referrer-Policy). É a única porta aberta (80/443). Banco e Redis ficam só na rede interna.
3. **Proxy confiável**: o Laravel confia nos cabeçalhos `X-Forwarded-*` (`trustProxies('*')`). É seguro porque o PHP só é alcançado pelo Nginx, e o Caddy substitui o `X-Forwarded-For` mandado pelo visitante. Sem isso os links assinados (arquivos, confirmação de e-mail) falhariam atrás do HTTPS (pendência do ADR 0018).
4. **Uma configuração só**: `backend/.env` serve ao Laravel e ao Docker Compose (`--env-file`). Modelo em `backend/.env.production.example`. `scripts/publicar.sh` gera `APP_KEY` e a senha do banco na primeira vez, recusa um `.env` que não seja de produção, faz cópia do banco antes de atualizar e sobe com `--wait`.
5. **Migrations** rodam no início do serviço `php`; fila e agendador esperam ele ficar saudável.
6. **Armazenamento indisponível não derruba o site**: `artzen:storage-setup` só avisa quando não consegue conferir ou criar um bucket; o `/health` mostra o problema.
7. **Cópias do banco** (`artzen:backup`): `pg_dump` em formato próprio do PostgreSQL (comprimido), enviado a um bucket separado (`BACKUP_AWS_*`, de preferência em outro provedor), todo dia; guarda 30 dias e nunca apaga a mais nova. A imagem traz o cliente do PostgreSQL 17 (repositório oficial do PostgreSQL), igual ao servidor. Todo mês, `artzen:backup --testar` restaura a cópia mais recente num banco temporário e confere contas e estúdios. Falhas mandam e-mail para `BACKUP_ALERT_EMAIL`. `artzen:restore` volta uma cópia, com confirmação.
8. **Testes no GitHub** (`.github/workflows/testes.yml`) a cada envio: backend (Pint, Larastan, Pest com PostgreSQL, Redis e SeaweedFS), frontend (tipagem, lint, Vitest, build) e montagem das duas imagens de produção. Os testes ponta a ponta não entram (precisam do ambiente Docker completo e levam uns 7 minutos).
9. **Documentação da API** (`/docs/api`) fica fechada em produção (padrão do Scramble).

## Consequências

- Um servidor só: se a VPS cair, o site cai até ela voltar. Os dados ficam protegidos pelas cópias diárias fora do servidor; os arquivos ficam no provedor de S3.
- Atualizar deixa o site alguns segundos fora do ar (troca de contêineres).
- Os arquivos (S3) não entram na cópia do banco; a recomendação é ligar o versionamento do bucket.
