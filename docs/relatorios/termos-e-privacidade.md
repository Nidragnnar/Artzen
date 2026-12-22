# Relatório — Termos de uso e política de privacidade (2026-12-21)

Decisões no [ADR 0017](../adr/0017-termos-e-privacidade.md). **Os textos são rascunho e precisam de revisão jurídica antes do lançamento.**

## O que foi feito

- Páginas `/termos` e `/privacidade`, no rodapé do site, no cadastro e na Ajuda, com índice e aviso de rascunho.
- Política escrita a partir do que o sistema faz: dados tratados, finalidades e bases legais, compartilhamento (Stripe, e-mail, hospedagem), transferência internacional, retenção, direitos e onde exercê-los no app, cookies, segurança, menores.
- Termos: conta, planos e pagamento, conteúdo, portfólio e links públicos, uso aceitável, equipes, disponibilidade, responsabilidade, encerramento, lei e foro.
- Cadastro exige o aceite (tela e servidor) e grava data e versão; o aceite entra na exportação dos dados.
- Variáveis `LEGAL_*` para o responsável, contato, foro, versão e rascunho.

## Testes

- Backend: 220 testes (novo: cadastro recusado sem aceite; aceite gravado com a versão). Análise estática e formatação sem erros.
- Frontend: 53 testes; tipagem, lint e build sem erros.
- Ponta a ponta: **44 de 44**, computador e celular. O teste novo abre as páginas pelo rodapé, tenta cadastrar sem aceitar, abre a política em outra aba pelo cadastro, aceita e confere a versão gravada.
- Telas conferidas no computador e no celular, sem rolagem lateral.

## Corrigido no caminho

- A Ajuda (e as páginas novas, que usam o mesmo estilo) ficava sem margem lateral no celular: o texto encostava na borda.

## Pendente (com você e com um advogado)

- Revisão jurídica dos dois textos.
- Preencher `LEGAL_NAME`, `LEGAL_DOCUMENT`, `LEGAL_CONTACT`, `LEGAL_FORUM` e os itens destacados (provedores de e-mail e hospedagem, prazo dos registros, impostos).
- Depois disso, `LEGAL_DRAFT=false`.

## Não testado

- Leitor de tela e celular de verdade.
