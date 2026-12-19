# ADR 0001 — Stack e monorepo

- Status: aceita (2026-12-19)

## Contexto
A especificação define Vue 3 + TS + Vite no frontend e Laravel 12 + PostgreSQL no backend, num monólito modular.
O Laravel 12 perde correções de segurança em 24/02/2027; o Laravel 13 (lançado no 1º tri de 2026) recebe correções de segurança até 2028 e exige PHP 8.3+.

## Decisão
- **Laravel 13** com **PHP 8.4** (em vez do Laravel 12).
- Um único repositório git com `backend/`, `frontend/`, `e2e/`, `docker/`, `docs/`.
- Sem microsserviços.

## Consequências
- Lançamento do produto não começa em versão sem suporte.
- Pacotes de terceiros precisam suportar Laravel 13 (conferido na instalação).
