# Relatório — Fase 1: identidade e autenticação

Data: 2026-12-19. Critério da especificação: *usuário consegue criar conta, entrar e acessar seu próprio workspace.* — **atendido** (verificado manualmente e por testes ponta a ponta).

## O que foi implementado

### Backend
- Tabelas `workspaces` e `workspace_members` (UUID v7, chaves estrangeiras, papel com CHECK, `unique(workspace_id, user_id)`, soft delete no workspace).
- `POST /api/v1/auth/register`, `/login`, `/logout`, `GET /auth/me` (sessão por cookie do Sanctum + CSRF).
- `GET /api/v1/workspaces`, `GET/PATCH /api/v1/workspace` (workspace ativo pelo cabeçalho `X-Workspace-Id`).
- Isolamento: middleware de workspace (404 para quem não é integrante) + Policy (só dono/admin edita).
- Limites: 5 tentativas de login por e-mail+IP; cadastro por IP configurável.
- Mensagens de erro e validação em português.
- Plano (`free`/`pro`/`studio`) configurável em `config/plans.php`; ainda só informativo.

### Frontend
- Telas de **login** e **cadastro** com validação no navegador (zod) e erros do servidor no campo certo.
- **Layout principal** com sidebar recolhível (vira gaveta no celular), nome do workspace e menu do usuário (configurações, tema, sair).
- **Visão geral** com os dados reais do workspace e um estado vazio honesto (sem números inventados).
- **Configurações**: nome, moeda padrão e fuso do workspace; tema claro/escuro. Integrantes sem permissão veem o formulário bloqueado.
- Proteção de rotas: sem sessão vai para o login e volta ao destino depois; sessão expirada avisa e volta ao login.
- Toasts de feedback, skeleton no carregamento, página 404, textos centralizados em `src/i18n`.

## Verificações

| Verificação | Resultado |
|---|---|
| Pest (backend) | 33 testes, 163 asserções — todos passando |
| Pint / Larastan nível 6 | sem erros |
| Vitest + tipagem + lint (frontend) | 31 testes passando, sem erros |
| Playwright (computador + celular) | 14 testes passando |
| Teste manual no navegador | cadastro, validação, visão geral, configurações, toast |

Testes de isolamento entre workspaces (backend): lista só os próprios, 404 ao pedir workspace alheio, id inválido, edição cruzada bloqueada, integrante comum recebe 403, campos não permitidos ignorados (mass assignment), 401 sem sessão. O Playwright repete o teste de acesso cruzado com duas contas reais.

O banco de desenvolvimento teve backup antes dos testes e foi restaurado depois (está vazio, pronto para você criar sua conta).

## Limitações e pendências
- Sem verificação de e-mail e sem "esqueci minha senha". **Feito depois:** [ADR 0018](../adr/0018-senha-email-e-conta.md).
- O cadastro informa quando um e-mail já está em uso (facilita descobrir contas). Aceitável agora; rever junto com a verificação de e-mail.
- Logs de auditoria ainda não existem (tabela `activity_logs` entra na Fase 2).
- Sidebar mostra só Visão geral e Configurações: os outros módulos entram quando funcionarem (regra de não ter botão decorativo). "Ajuda" também não foi incluída.
- Troca entre vários workspaces está pronta na interface, mas ainda não há como criar um segundo workspace nem convidar integrantes (Studio, fase futura).
- Textos só em pt-BR; a estrutura de tradução está pronta para inglês. **Feito depois:** interface em inglês ([ADR 0019](../adr/0019-estudios-reabrir-planilha-miniaturas-ingles.md)).
