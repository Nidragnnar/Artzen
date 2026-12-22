# Relatório — Preparação para produção (2026-12-21)

Decisões no [ADR 0020](../adr/0020-producao-vps-docker.md). Guia para o dono do produto: [publicar.md](../publicar.md).

## O que foi feito

- Imagens de produção (PHP e Nginx com a tela compilada), Caddy com HTTPS automático e `compose.prod.yaml`.
- Modelo `backend/.env.production.example`, confiança no proxy, logs diários.
- `scripts/preparar-servidor.sh` (Ubuntu 24.04: atualizações automáticas, firewall, troca, Docker) e `scripts/publicar.sh` (publica e atualiza, com cópia antes).
- Cópias do banco: diária, teste mensal automático, restauração, aviso por e-mail.
- Testes automáticos no GitHub.

## Testes

- Backend: 251 testes (6 novos das cópias), Larastan e Pint sem erros. A suíte foi rodada também sem S3 e sem Redis, para prever o GitHub; daí veio a inclusão dos dois no fluxo.
- Fluxo do GitHub conferido com actionlint; scripts com shellcheck (sem avisos).
- **Produção montada e rodando no PC**, separada do desenvolvimento, com HTTPS local:
  - todas as rotas (página inicial, SPA, API, ajuda, portfólio, `/up`) e cabeçalhos de segurança conferidos; `/docs/api` fechado (403);
  - 30 de 34 testes ponta a ponta passaram contra ela (cadastro, comissões, arquivos com links assinados pela HTTPS, portfólio, portal, planos, privacidade); os 4 restantes dependem de comandos no ambiente de desenvolvimento;
  - cópia real com `pg_dump`, banco estragado de propósito e restaurado: dados idênticos (mesmo md5);
  - teste mensal da cópia: restaurou num banco temporário e apagou-o.
- `publicar.sh` testado numa cópia do projeto, do zero e como atualização (cerca de 20 s cada); recusa um `.env` de desenvolvimento.
- Ponta a ponta do desenvolvimento depois das mudanças: 16 de 16 (autenticação, financeiro e arquivos, itens novos).

## Problemas encontrados e corrigidos

- Caddy não iniciava com o e-mail do certificado vazio: a opção saiu (o Let's Encrypt deixou de mandar avisos por e-mail e o Caddy renova sozinho).
- S3 mal configurado derrubava o site inteiro na subida: agora só avisa.
- Testes do `/health` precisam de Redis e S3 de verdade: incluídos no fluxo do GitHub.

## Não testado

- Numa VPS real, com domínio e certificado do Let's Encrypt de verdade (só HTTPS local).
- `preparar-servidor.sh` (precisa de um Ubuntu de verdade; só conferido o texto do script).
- Provedores reais de S3 (R2/B2) e de e-mail.
- O fluxo do GitHub rodando lá (só depois do envio).
- Desempenho com muitos usuários.
