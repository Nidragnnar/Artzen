# Relatório — Segundo estúdio, reabrir, planilha, miniaturas e inglês (2026-12-21)

Decisões no [ADR 0019](../adr/0019-estudios-reabrir-planilha-miniaturas-ingles.md).

## O que foi feito

- **Criar estúdio:** opção "Criar estúdio" no seletor de estúdios (nome, moeda e fuso). No Free, recusado com explicação; com o estúdio atual no Pro ou Studio, cria e já entra no novo.
- **Reabrir comissão:** em "Mudar status", comissões entregues e canceladas mostram "Reabrir como"; concluída também pode voltar para produção.
- **Exportar planilha:** botão no Financeiro, baixa o CSV do mês (ou do ano, no Pro).
- **Miniaturas:** WebP de até 640 px para imagens grandes, em listas, galerias, portal e portfólio público.
- **Inglês:** interface inteira traduzida, seletor em Preferências e na tela de entrar, mensagens da API em inglês.

## Testes

- Backend: 245 testes (14 novos: estúdio no Free, com teste grátis, com plano pago, estúdio de outra pessoa, validação; reabrir e limite ao reabrir; planilha do mês com proteção de fórmula e isolamento, planilha anual e permissão; miniatura gerada, entregue, apagada, imagem pequena/GIF sem miniatura e comando; idioma da API). Análise estática sem erros.
- Frontend: 53 testes; tipagem (inclui conferir que o inglês tem todas as chaves), lint e build sem erros.
- Ponta a ponta: 6 novos (computador e celular) passando. Suíte inteira: 53 de 54; o teste antigo da equipe estourou o tempo no celular com 3 testes ao mesmo tempo e passou sozinho (4 de 4, 26 s).
- Telas conferidas por captura: janela de novo estúdio, Financeiro com o botão e app em inglês, no computador e no celular, sem rolagem lateral.

## Não testado

- Abrir o CSV no Excel e no Google Planilhas de verdade (conferido só o conteúdo do arquivo).
- Miniaturas de imagens muito grandes (o teste usa 1200×900).
- Revisão do inglês por falante nativo.
- Celular de verdade e leitor de tela.
