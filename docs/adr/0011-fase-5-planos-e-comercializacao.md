# ADR 0011 — Fase 5: planos, limites, assinaturas e páginas públicas

Data: 2026-12-20. Status: aceita. Decisões validadas pelo dono do produto em 2026-12-20.

## Contexto
A especificação pede planos Free/Pro/Studio com limites e preços configuráveis, assinaturas, onboarding, landing page e documentação pública. Também diz: "Não implementar cobrança recorrente na primeira etapa. Preparar a arquitetura para integração futura com Stripe."

## Decisões

1. **Catálogo de planos em `config/plans.php`, assinaturas no banco.** Preços (centavos, USD), limites e recursos ficam na configuração (e em variáveis `PLANS_*`). Não criamos a tabela `plans` prevista no documento 00: duplicaria a configuração. A tabela `subscriptions` guarda o plano e o preço da época, para histórico.
2. **No máximo uma assinatura vigente por workspace**, garantido por índice único parcial (`status IN ('trialing','active')`).
3. **Expiração verificada na leitura.** Quando o período acaba, a assinatura vira `expired` na próxima consulta e o workspace volta ao Free. Não depende de tarefa agendada.
4. **Voltar ao Free não apaga nada.** Os limites só bloqueiam a criação de coisas novas (cliente, comissão ativa, arquivo, trabalho do portfólio). O que já existe continua visível e editável.
5. **Limites verificados dentro da transação, com trava do workspace** (`SELECT … FOR UPDATE`), para dois pedidos simultâneos não passarem do limite. O upload confere antes de enviar ao armazenamento e de novo dentro da transação.
6. **Erro padronizado:** `403` com `code` `plan_limit` ou `plan_feature` e `plan: {key, limit}`. O app mostra um aviso com o botão "Ver planos" (também sobre janelas abertas).
7. **Recursos do Pro aplicados de fato:** link de acompanhamento (criação), relatório anual e banner do portfólio (mais o rodapé sem a marca Artzen). Links já criados continuam funcionando até expirar ou ser revogados.
8. **Cobrança sem gateway:** teste grátis do Pro pelo app (uma vez por workspace, sem cartão) e ativação manual pelo comando `php artisan plans:set <slug|id> <pro|studio|free> [--months=N] [--ref=...]`. O `SubscriptionManager` (`activate`/`cancel`) é o ponto onde um webhook do Stripe entraria; a coluna `provider` já aceita `stripe`.
9. **Studio "em breve":** aparece com preço, mas sem como assinar, porque equipe (convites e permissões) ainda não existe. *Superada pelo [ADR 0013](0013-equipe-e-permissoes.md): o Studio passou a disponível com equipe e permissões.*
10. **Página inicial (`/`) e guia (`/ajuda`) em HTML do servidor**, como o portfólio (ADR 0010): bons para busca e prévia de link, sem JavaScript. Quem já está logado é levado ao painel, que passou de `/` para `/dashboard`.
11. **Lista do que cada plano oferece gerada dos limites** (`PlanHighlights`): mudar um limite na configuração muda a página inicial, a ajuda e a tela de planos.
12. **Primeiros passos calculados dos dados reais** (cliente, comissão, lançamento, arquivo, portfólio publicado). Só o dono ou um administrador esconde a lista.
13. **Limite de pedidos da API configurável** (`AUTH_API_PER_MINUTE`, padrão 120). O ambiente local usa 600 porque os testes ponta a ponta rodam em paralelo pelo mesmo IP.

## Validadas pelo dono do produto (2026-12-20)
- "Estatísticas" do Pro: os gráficos da Visão geral continuam no Free. Restringir tiraria valor do plano gratuito; fica como decisão comercial.
- Limites do Free que a especificação não fixou: 500 MB de arquivos e 12 trabalhos no portfólio. Pro: 10 GB. Studio: 50 GB e 5 integrantes.
- Teste grátis de 14 dias (`PLANS_TRIAL_DAYS`; 0 desliga).
- Contato para assinar (`BILLING_CONTACT`, e-mail ou endereço): sem valor, a tela mostra "Pagamento online em breve".
