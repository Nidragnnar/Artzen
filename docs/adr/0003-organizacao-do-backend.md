# ADR 0003 — Organização do backend

- Status: aceita (2026-12-19)

## Contexto
A especificação lista `app/Modules` junto de `app/Actions`, `app/Services`, `app/Models`, `app/Policies`: dois estilos para a mesma coisa.

## Decisão
- Pastas padrão do Laravel, com **subpastas por domínio** (`app/Actions/Commissions`, `app/Http/Requests/Clients`…). Sem `app/Modules`.
- Controller fino → FormRequest (validação) → Policy (autorização) → Action (caso de uso, com transação) → API Resource (saída).
- Services só para lógica compartilhada (ex.: máquina de status, limites de plano).
- Sem repositórios genéricos sobre o Eloquent.

## Consequências
- Descoberta automática de Policies e comandos `make:*` funcionam sem configuração.
