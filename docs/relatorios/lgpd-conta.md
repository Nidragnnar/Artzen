# Relatório — Exportação e exclusão da conta (LGPD)

Data: 2026-12-21. Decisões no [ADR 0014](../adr/0014-lgpd-exportacao-e-exclusao.md).

## O que foi feito

- **Baixar meus dados**: ZIP com cadastro, estúdios de que a pessoa é dona (todas as tabelas e os arquivos originais) e as ações dela em estúdios de outras pessoas. Montado pela fila, aviso por e-mail, download com a sessão por 7 dias, um pedido por hora.
- **Excluir a conta**: pede a senha, cancela assinatura paga no Stripe, apaga a conta, os estúdios de que é dona e os arquivos; envia e-mail de confirmação. Estúdio com outros integrantes bloqueia, com a lista na tela.
- Limpeza automática dos ZIPs vencidos (`account:prune-exports`, de hora em hora, serviço `scheduler`).
- Página **Configurações → Privacidade e dados** e atalho em Configurações.

## Testes

- Backend: 202 testes (13 novos: conteúdo do ZIP, senha fora do ZIP, download só pela própria pessoa, vencido, intervalo entre pedidos, estúdios de outras pessoas, exclusão completa, senha errada, bloqueio por equipe, autoria em outro estúdio, cancelamento no Stripe, Stripe fora do ar, limpeza agendada). Análise estática sem erros.
- Frontend: 53 testes; tipagem, lint e build sem erros.
- Ponta a ponta: 36 testes, no computador e no celular. Os novos fazem o caminho inteiro no ambiente real: exportação pela fila, download pelo navegador, segundo pedido recusado, senha errada, exclusão, login recusado depois; e o bloqueio por equipe.
- Na suíte inteira, o teste antigo da equipe estourou o tempo uma vez no computador (lentidão com 3 testes ao mesmo tempo); rodando sozinho passou em 35 s.
- E-mails conferidos no Mailpit (exportação pronta e conta excluída).

## Não testado

- Exportação muito grande (perto do limite de armazenamento do plano): os testes usaram poucos arquivos pequenos.
- Cancelamento real de assinatura no Stripe: testado com o Stripe simulado.
- Celular de verdade e leitor de tela.

## Limitações

- Quem é dono de um estúdio com equipe precisa passar o estúdio para alguém ou remover a equipe antes (a transferência existe desde 2026-12-21).
- Sem período de carência: a exclusão é imediata.
- O cliente no Stripe não é apagado automaticamente.
