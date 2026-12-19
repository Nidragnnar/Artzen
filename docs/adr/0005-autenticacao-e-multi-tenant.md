# ADR 0005 — Autenticação e isolamento de workspaces

- Status: aceita (2026-12-19); implementação na Fase 1

## Decisão
- Sanctum em **modo SPA**: cookie de sessão `HttpOnly` + CSRF, sessões no Redis. SPA e API na mesma origem.
- Banco único com `workspace_id` em toda tabela de domínio.
- Três camadas: middleware `ResolveWorkspace` (confere participação em `workspace_members`), trait `BelongsToWorkspace` (escopo global + preenchimento automático) e Policies.
- Recurso de outro workspace responde **404**.
- O frontend nunca envia `workspace_id` no corpo.
- Testes de acesso cruzado obrigatórios para todo recurso.
