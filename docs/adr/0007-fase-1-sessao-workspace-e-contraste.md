# ADR 0007 — Fase 1: sessão, workspace ativo e contraste da cor primária

- Status: aceita (2026-12-19)

## Workspace ativo
- O frontend envia o workspace ativo no cabeçalho `X-Workspace-Id`; o middleware `workspace` (`ResolveWorkspace`) confere se o usuário é integrante. Se não for (ou o id for inválido), responde **404**, sem revelar que o workspace existe.
- Sem cabeçalho, vale o primeiro workspace do usuário (por data de entrada).
- O workspace resolvido fica em `CurrentWorkspace` (escopo por requisição). Autorização por ação fica nas Policies (`WorkspacePolicy`).
- O trait `BelongsToWorkspace` (escopo global por workspace nos models de domínio) entra na Fase 2, junto com o primeiro model de domínio (clientes). Criá-lo agora seria abstração sem uso.

## Cadastro e login
- Cadastro cria usuário + workspace (papel `owner`, plano `free`) numa transação e já entra na conta.
- Login limitado a 5 tentativas por e-mail+IP; cadastro limitado por IP (`AUTH_REGISTER_PER_MINUTE`, padrão 5; o `.env` local usa 60 para os testes ponta a ponta).
- Senha: mínimo 8 caracteres com letras e números; em produção também é recusada se aparecer em vazamentos conhecidos (`uncompromised`).
- Mensagens da API em pt-BR via `laravel-lang/common` (apenas dev: os arquivos ficam versionados em `backend/lang`).

## Contraste da cor primária
- O roxo da especificação, `#8B5CF6`, com texto branco tem contraste ~4,2:1, abaixo do mínimo WCAG AA (4,5:1).
- Decisão: `#8B5CF6` continua como **cor da marca** (`--brand`: logo, anel de foco, gráficos). Botões usam `--primary` = `#7C3AED` (5,7:1 com branco). Texto roxo usa `--primary-text` (`#A78BFA` no escuro, `#6D28D9` no claro).
- Visualmente a diferença é pequena; a identidade continua a mesma.
