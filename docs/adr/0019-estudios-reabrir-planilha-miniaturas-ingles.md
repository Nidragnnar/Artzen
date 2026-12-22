# ADR 0019 — Segundo estúdio, reabrir comissão, planilha, miniaturas e interface em inglês

Status: aceita (implementada em 2026-12-21)

## Contexto

Pendências listadas depois da Fase 5: só dava para entrar em outro estúdio por convite; comissões entregues ou canceladas não reabriam; não havia exportação em planilha; imagens grandes eram servidas no tamanho original; a interface só existia em português.

## Decisões

1. **Criar outro estúdio** pelo seletor de estúdios (`POST /api/v1/workspaces`). A pessoa vira dona e o estúdio nasce no **Free**. Regra da especificação ("Free: 1 workspace"): cada pessoa tem no máximo **1 estúdio próprio no Free**; para criar outro, os que ela já tem precisam estar num plano pago (teste grátis não conta). Teto geral de 20 estúdios próprios contra abuso. Configurável: `PLANS_FREE_OWNED_WORKSPACES`, `PLANS_MAX_OWNED_WORKSPACES`. Estúdios de outras pessoas em que ela participa não contam.
2. **Reabrir comissão** (revê o ADR 0008): entregue → em produção; concluída → em produção; cancelada → consulta. Fica no histórico como mudança de status. Reabrir respeita o limite de comissões ativas do plano.
3. **Planilha** = CSV dos lançamentos do período do relatório (mês, ou ano no Pro), no formato do Excel em português: `;`, vírgula decimal, BOM UTF-8; despesas negativas para somar direto. Texto que começa com `= + - @` ganha apóstrofo (evita fórmula maliciosa). Sem biblioteca de XLSX: CSV abre no Excel e no Google Planilhas.
4. **Miniaturas** WebP de até 640 px, geradas na fila logo após o envio (GD, já instalado). Só para PNG/JPG/WEBP com lado maior que 640 px e mais de 200 KB: pixel art pequena já é leve e ficaria borrada; GIF fica de fora para não perder a animação. O original nunca muda e é o que se baixa. Listas, galerias, portal do cliente e cartões do portfólio público usam a miniatura; o servidor entrega o original enquanto ela não existe. Excluir o arquivo (ou a conta) apaga a miniatura junto. Comando `files:thumbnails` gera as das imagens antigas. A miniatura não conta no armazenamento do plano.
5. **Interface em inglês**: `en.ts` com as mesmas chaves do pt-BR (a tipagem acusa chave faltando). Escolha em Configurações → Preferências ou na tela de entrar, guardada no aparelho; datas e valores seguem o idioma. O padrão continua pt-BR. A API responde no idioma escolhido pelo cabeçalho `X-Locale` (não usa `Accept-Language`, que é o idioma do navegador e não a escolha da pessoa).

## Consequências

- Continuam só em português: e-mails, páginas públicas do servidor (início, ajuda, termos, privacidade, portfólio público) e dados criados no cadastro (ex.: "Estúdio de Ana").
- Rodar `php artisan files:thumbnails` uma vez em ambientes que já têm imagens.
