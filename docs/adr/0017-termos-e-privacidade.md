# ADR 0017 — Termos de uso e política de privacidade

Status: aceita (implementada em 2026-12-21). **Os textos são rascunho até revisão jurídica.**

## Contexto

Era o último pendente da Fase 5. Para receber clientes pagantes e cumprir a LGPD (art. 6º, VI; art. 9º), o Artzen precisa dizer o que faz com os dados e quais são as regras de uso, e precisa provar que a pessoa aceitou. Quem escreve o texto definitivo é um advogado; o que dá para fazer agora é o texto-base fiel ao que o sistema faz de verdade e a estrutura para trocá-lo sem mexer em código.

## Decisões

1. **Páginas do servidor**, como a Ajuda: `/termos` e `/privacidade`, ligadas no rodapé do site, no cadastro e na Ajuda. Abrem sem login e sem JavaScript.
2. **O texto descreve o sistema real**, não um modelo genérico: cookies e armazenamento local que existem, Stripe (sem dados de cartão no Artzen), prazo do arquivo de exportação, o que a exclusão apaga e o que fica, ausência de rastreadores, papéis da LGPD.
3. **Controlador e operador.** Nos dados da conta, o Artzen é controlador. Nos dados de clientes que o artista cadastra, o artista é controlador e o Artzen é operador. Isso define quem responde ao cliente do artista.
4. **Rascunho visível.** Com `LEGAL_DRAFT=true` (padrão), as páginas mostram um aviso de rascunho e destacam em amarelo os dados ainda não preenchidos (responsável, CPF/CNPJ, contato, foro, provedores, prazo dos registros do servidor, impostos). Dados do responsável vêm de `LEGAL_*`, não do código.
5. **Aceite registrado.** O cadastro exige marcar "Li e aceito"; o servidor recusa sem isso (não basta a tela). Grava `terms_accepted_at` e `terms_version` (`LEGAL_VERSION`, uma data). O aceite entra no arquivo de exportação. Vale também para quem cria conta pelo convite de equipe.
6. **Contas antigas** ficam com o aceite vazio. Não há tela para pedir novo aceite quando o texto muda: a política diz que mudanças importantes serão avisadas antes.

## Consequências

- Antes de lançar: revisão jurídica, preencher `LEGAL_*`, completar os itens destacados e só então `LEGAL_DRAFT=false`. Ao mudar o texto, mudar `LEGAL_VERSION`.
- Não há pedido de novo aceite nem histórico de versões aceitas por pessoa (só a última).
- Não há troca de nome ou e-mail da conta pelo app; a política orienta pedir pelo contato.
