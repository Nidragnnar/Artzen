# ADR 0014 — Exportação e exclusão da conta (LGPD)

Status: aceita (implementada em 2026-12-21)

## Contexto

A LGPD dá ao titular o direito de receber os próprios dados (portabilidade, art. 18, V) e de pedir a eliminação deles (art. 18, VI). Até aqui só era possível apagar itens soltos; a conta e os estúdios ficavam para sempre.

## Decisões

1. **Exportação em ZIP, montada pela fila.** `POST /api/v1/account/exports` cria o pedido; o job `ExportAccountData` monta o ZIP, guarda em `exports/{usuário}/{id}.zip` no armazenamento privado e avisa por e-mail. A tela atualiza sozinha enquanto o pedido está em preparo.
2. **O que vai no ZIP:**
   - `conta.json`: cadastro, estúdios de que a pessoa participa (papel e permissões), as ações dela em estúdios de outras pessoas e as exportações já pedidas;
   - `estudios/<slug>/`: um por estúdio **de que a pessoa é dona**, com um JSON por tabela (inclusive itens na lixeira) e os arquivos originais em `arquivos/`.
   - Nos estúdios de outras pessoas, os clientes, comissões e arquivos são do dono do estúdio: não vão no ZIP de quem só participa.
   - Senha, tokens de sessão e hashes dos links e convites nunca saem.
3. **Download só com a sessão da própria pessoa**, por 7 dias (`ACCOUNT_EXPORT_DAYS`). Um pedido por hora (`ACCOUNT_EXPORT_COOLDOWN`). O comando `account:prune-exports` roda de hora em hora (novo serviço `scheduler` no Docker) e apaga ZIPs vencidos e pedidos travados há mais de um dia.
4. **Exclusão imediata, com a senha.** `DELETE /api/v1/account` apaga a conta e os estúdios de que a pessoa é dona: banco numa transação, filhos antes dos pais (não depende da ordem das cascatas), e depois os arquivos e ZIPs do armazenamento. Sem período de carência: o pedido é explícito e confirmado por senha, e a tela recomenda baixar os dados antes. Limite de 5 tentativas por minuto.
5. **Estúdio com outros integrantes bloqueia a exclusão.** Apagar levaria junto o trabalho da equipe, e ainda não existe transferência de dono. A tela lista os estúdios e quantas pessoas há em cada um; o dono remove a equipe e então exclui.
6. **Assinatura paga é cancelada no Stripe antes de apagar.** Se o Stripe não responder, nada é apagado e a pessoa tenta de novo (senão ele continuaria cobrando um estúdio que não existe mais). O cliente no Stripe e os registros de pagamento ficam lá pelo prazo legal; `billing_incidents` perde o vínculo com o estúdio (o banco põe `NULL`).
7. **Em estúdios de outras pessoas**, a pessoa sai da equipe e o que ela fez continua lá, sem autor (`author_id`, `actor_id`, `uploaded_by` viram `NULL`).
8. **Confirmação por e-mail** depois da exclusão, com os nomes dos estúdios apagados. O log guarda só o ID do usuário e a quantidade de estúdios, sem nome nem e-mail.

## Consequências

- Nova tabela `data_exports` e nova página **Configurações → Privacidade e dados** (`/settings/privacy`).
- O Docker ganhou o serviço `scheduler` (`php artisan schedule:work`).
- Pendentes: transferir o estúdio para outra pessoa (destravaria a exclusão com equipe), apagar o cliente no Stripe a pedido e os textos legais (termos de uso e política de privacidade), que precisam de revisão jurídica.
