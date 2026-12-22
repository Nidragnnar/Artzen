# Relatório — Esqueci minha senha, conta e confirmação de e-mail (2026-12-21)

Decisões no [ADR 0018](../adr/0018-senha-email-e-conta.md).

## O que foi feito

- **Esqueci minha senha:** link no login, e-mail com link de 60 min e uso único, tela para criar a nova senha. Resposta igual com ou sem conta.
- **Configurações → Conta:** nome; e-mail (só muda depois de confirmar o novo; dá para reenviar o link ou desistir); senha (pede a atual; outros aparelhos saem da conta, este continua; aviso por e-mail).
- **Confirmação de e-mail:** link enviado no cadastro, aviso no topo do app até confirmar, botão de reenviar. Criar nova senha pelo e-mail também confirma.
- Avisos de segurança: senha trocada (para o e-mail da conta) e e-mail trocado (para o endereço antigo).

## Testes

- Backend: 231 testes (11 novos: resposta igual sem conta, link de uso único, senha fraca e token inventado, troca de nome, senha com a atual errada e certa, troca de e-mail pendente até confirmar, desistir, endereço tomado no meio-tempo, link do cadastro, link vencido ou adulterado, reenvio). Análise estática e formatação sem erros.
- Frontend: 53 testes; tipagem, lint e build sem erros.
- Ponta a ponta: **48 de 48**, computador e celular. Os 2 testes novos usam os e-mails de verdade (Mailpit): confirmar o e-mail pelo link, pedir nova senha, criar e entrar com ela (a antiga é recusada); trocar nome, e-mail (confirmando pelo link) e senha, com um segundo navegador que sai da conta.
- Telas conferidas por captura no computador e no celular, sem rolagem lateral.

## Corrigido no caminho

- No celular, o aviso de confirmação espremia o texto ao lado dos botões; agora os botões descem para a linha de baixo.

## Não testado

- E-mails chegando numa caixa de entrada real (só Mailpit).
- Celular de verdade e leitor de tela.
