# ADR 0006 — Organização do frontend

- Status: aceita (2026-12-19)

## Decisão
- **TanStack Query** para todo dado vindo da API; **Pinia** só para estado do cliente (sessão, workspace atual, preferências).
- Cliente HTTP único em `src/services/http.ts` (cookies, CSRF, cabeçalho de workspace, tratamento central de erros).
- `src/features/<módulo>/` reúne páginas, componentes e chamadas de cada módulo.
- `src/components/ui` só para componentes do shadcn-vue; `src/components/shared` para componentes próprios reutilizáveis.
- Paleta como variáveis CSS; dark padrão, light disponível.
- Portfólio público (Fase 4) será renderizado pelo Laravel para SEO e prévias de link; a decisão final fica para a Fase 4.
