# Colocar o Artzen no ar (VPS com Docker)

Guia passo a passo. Leva umas 2 horas na primeira vez, a maior parte esperando DNS e cadastros.
Decisões técnicas no [ADR 0020](adr/0020-producao-vps-docker.md).

## O que você vai contratar

| Serviço | Para quê | Sugestões |
|---|---|---|
| **VPS** com Ubuntu 24.04, 2 processadores, 4 GB de memória, 40 GB de disco | Roda o app, o banco, a fila e o HTTPS | Hetzner, DigitalOcean, Contabo, Hostinger |
| **Domínio** | O endereço do Artzen | Registro.br (`.com.br`), Cloudflare, Porkbun |
| **Bucket S3 privado** para os arquivos | Uploads, portfólio, exportações | Cloudflare R2, Backblaze B2, AWS S3 |
| **Outro bucket** para as cópias do banco | Cópia diária fora do servidor (de preferência em outro provedor) | Backblaze B2 ou R2 |
| **E-mail transacional** (SMTP) | Confirmação de e-mail, senha, convites, avisos | Resend, Postmark, Brevo, Amazon SES |

Preços mudam: confira no site de cada um.

## 1. Domínio e DNS

No painel do domínio, crie (troque `203.0.113.10` pelo IP da sua VPS):

| Tipo | Nome | Valor |
|---|---|---|
| A | `@` (o próprio domínio) | `203.0.113.10` |
| A | `www` | `203.0.113.10` |

Se a VPS tiver IPv6, crie também registros `AAAA` com ele. Se usar Cloudflare, deixe a nuvem **cinza** (só DNS) no começo: o certificado HTTPS é emitido pelo próprio servidor.

## 2. Arquivos e cópias (S3)

1. Crie dois buckets **privados**: um para arquivos (ex.: `artzen-arquivos`) e outro para as cópias do banco (ex.: `artzen-backups`). Nunca marque como público.
2. Crie uma chave de acesso para cada um, com permissão só de ler e gravar objetos naquele bucket.
3. Anote: endereço (endpoint), região, nome do bucket, chave e segredo.
   - Cloudflare R2: endpoint `https://<id-da-conta>.r2.cloudflarestorage.com`, região `auto`.
   - Backblaze B2: endpoint `https://s3.<regiao>.backblazeb2.com`, região como `us-west-004`.

## 3. E-mail

1. No provedor de e-mail, adicione o seu domínio e crie no DNS os registros que ele mostrar (SPF, DKIM e, se pedir, MX). Sem eles os e-mails caem no spam.
2. Crie também um registro TXT `_dmarc` com o valor `v=DMARC1; p=none; rua=mailto:seu-email@seu-dominio`.
3. Anote os dados de SMTP: servidor, porta (587), usuário e senha.

## 4. Preparar a VPS

Entre no servidor pelo terminal (o provedor mostra o IP e a senha ou chave):

```bash
ssh root@203.0.113.10
apt-get update && apt-get install -y git
git clone https://github.com/Nidragnnar/Artzen.git /opt/artzen
cd /opt/artzen
bash scripts/preparar-servidor.sh
```

O script instala atualizações automáticas de segurança, firewall (só SSH, 80 e 443), memória de troca e o Docker. Se o repositório for privado, o `git clone` pede acesso: crie uma *deploy key* (GitHub → repositório → Settings → Deploy keys) ou um token só de leitura.

## 5. Configuração

```bash
cd /opt/artzen
cp backend/.env.production.example backend/.env
nano backend/.env
```

Preencha (o resto já vem certo):

| Campo | O que pôr |
|---|---|
| `APP_DOMAIN` | Seu domínio, sem `https://` (ex.: `artzen.com.br`) |
| `AWS_*` | Dados do bucket de arquivos |
| `BACKUP_AWS_*` | Dados do bucket das cópias |
| `BACKUP_ALERT_EMAIL` | Seu e-mail: recebe aviso se a cópia falhar |
| `MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD` | SMTP do provedor de e-mail |
| `STRIPE_*`, `BILLING_CONTACT` | Só quando for ligar o pagamento (passo 8) |
| `LEGAL_*` | Depois da revisão jurídica |

Deixe `APP_KEY` e `DB_PASSWORD` **vazios**: o script de publicação gera os dois na primeira vez. Depois disso, **não troque a senha do banco** no arquivo (o banco já foi criado com ela).

Guarde uma cópia do `backend/.env` num lugar seguro (gerenciador de senhas). Sem a `APP_KEY`, as sessões e dados criptografados não abrem.

## 6. Publicar

```bash
cd /opt/artzen
./scripts/publicar.sh
```

Na primeira vez leva uns 5 minutos (monta as imagens). No fim aparece `pronto: https://seu-dominio`.

Confira:

1. `https://seu-dominio` abre a página inicial, com cadeado no navegador.
2. `https://seu-dominio/api/v1/health` mostra `"status":"ok"` e os três serviços `ok`. Se `storage` estiver com `error`, revise os dados `AWS_*`.
3. Crie sua conta e veja se o e-mail de confirmação chega (e não caiu no spam).
4. Envie uma imagem em Arquivos e baixe de volta.

## 7. Atualizar para uma versão nova

```bash
cd /opt/artzen
./scripts/publicar.sh
```

O script baixa o código novo, faz uma **cópia do banco antes** (se ela falhar, não publica), monta as imagens e troca os contêineres. As mudanças no banco (migrations) rodam sozinhas. O site fica fora do ar só por alguns segundos.

## 8. Pagamento (Stripe) em produção

Siga a parte "Em produção" de [stripe.md](stripe.md): conta ativada, chave restrita `rk_live_...`, preços criados com `billing:stripe-setup` e webhook cadastrado no painel apontando para `https://seu-dominio/api/v1/webhooks/stripe`. Depois de editar o `backend/.env`, rode `./scripts/publicar.sh --sem-git`.

## Cópias do banco

- Todo dia às 03:30 (horário UTC, 00:30 em Brasília) uma cópia vai para o bucket de cópias. Ficam as dos últimos 30 dias.
- Todo dia 1º, às 05:00 UTC, a cópia mais recente é restaurada num banco temporário para provar que ela funciona. O banco do app não é tocado.
- Se qualquer um falhar, chega um e-mail para `BACKUP_ALERT_EMAIL`.

Comandos úteis (na pasta `/opt/artzen`):

```bash
# atalho para os comandos abaixo
alias artzen='docker compose -f compose.prod.yaml --env-file backend/.env'

artzen exec php php artisan artzen:backup            # cópia agora
artzen exec php php artisan artzen:backup --list     # lista as cópias
artzen exec php php artisan artzen:backup --testar   # testa a mais recente
```

**Restaurar** (só em emergência; apaga os dados atuais e põe os da cópia no lugar):

```bash
artzen exec php php artisan down                      # mostra "em manutenção"
artzen stop queue scheduler
artzen exec php php artisan artzen:restore            # mostra a lista e pede confirmação
artzen start queue scheduler
artzen exec php php artisan up
```

Os **arquivos** enviados (imagens, ZIPs) ficam no bucket do provedor, que já guarda várias cópias internas; eles não entram na cópia do banco. Para proteção extra, ligue o versionamento do bucket no painel do provedor.

## Problemas comuns

| Sintoma | O que fazer |
|---|---|
| Navegador avisa que o site não é seguro | O DNS ainda não aponta para a VPS ou as portas 80/443 estão bloqueadas no painel do provedor. Veja `artzen logs caddy`. |
| Links dos e-mails dizem "vencido" | `APP_DOMAIN`/`APP_URL` diferentes do endereço real. Corrija e rode `./scripts/publicar.sh --sem-git`. |
| E-mails não chegam | Confira os dados SMTP e os registros SPF/DKIM. Veja `artzen logs queue`. |
| Algo quebrou depois de atualizar | `artzen logs php --tail 100`. Para voltar o código: `git checkout <versão anterior>` e `./scripts/publicar.sh --sem-git`. |

Os registros do app ficam em `artzen exec php ls storage/logs` (um arquivo por dia, 14 dias).
