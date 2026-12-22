# ADR 0018 — Esqueci minha senha, dados da conta e confirmação de e-mail

Status: aceita (implementada em 2026-12-21)

## Contexto

Pendente desde a Fase 1: quem esquecia a senha perdia a conta, não havia como trocar nome, e-mail ou senha pelo app, e o e-mail do cadastro nunca era confirmado (avisos e o link de nova senha podiam ir para o endereço de outra pessoa).

## Decisões

1. **Esqueci minha senha** pelo mecanismo padrão do Laravel (tabela `password_reset_tokens`, link válido por 60 min, uso único, no máximo 1 pedido por minuto por conta), com e-mail próprio em português e link para a tela do app (`/reset-password`). A resposta é sempre a mesma, com ou sem conta, para não revelar quem tem cadastro. Limite de 5 pedidos por minuto por IP (`AUTH_RESET_PER_MINUTE`).
2. **Nova senha derruba os outros aparelhos.** O middleware de sessão do Sanctum compara o hash da senha guardado na sessão: depois de trocar, as outras sessões saem; a atual continua (troca pela tela Conta). O token "manter conectado" também é trocado.
3. **Troca de senha e de e-mail pedem a senha atual** e têm o mesmo limite das outras ações com senha (5 por minuto). Troca de senha avisa por e-mail.
4. **O e-mail novo só vale depois de confirmado.** Fica em `pending_email` até a pessoa abrir o link enviado a ele; até lá, o antigo continua sendo o de login. Na confirmação, o antigo recebe um aviso. Se outra conta pegou o endereço nesse meio-tempo, a troca é cancelada.
5. **Confirmação de e-mail não bloqueia o uso.** O cadastro envia o link e o app mostra um aviso no topo até confirmar. Bloquear o app atrapalharia o primeiro uso; o risco principal (avisos para o endereço errado) fica visível e fácil de resolver. Criar a nova senha pelo link do e-mail também confirma o endereço.
6. **Link de confirmação** assinado, válido por 24 h (`AUTH_VERIFICATION_EXPIRE`), com o hash do endereço: se o e-mail mudar depois de enviado, o link antigo deixa de valer. Não pede login (a assinatura é a credencial) e volta para Configurações → Conta com o resultado.

## Consequências

- Contas antigas aparecem como "não confirmadas" até abrir o link (botão "Reenviar" no aviso e na página Conta).
- Em produção atrás de proxy com HTTPS, os proxies confiáveis precisam estar configurados, senão a assinatura do link não confere. *Resolvido no [ADR 0020](0020-producao-vps-docker.md).*
- Não há confirmação em duas etapas (2FA) nem lista de sessões abertas.
