# ADR 0010 — Fase 4: portfólio público e portal do cliente

Status: aceito · Data: 2026-12-19

## Contexto
A Fase 4 permite ao artista apresentar trabalhos numa página pública (`/@nome`) e dar ao cliente um link seguro para acompanhar o pedido. A especificação exige: ocultar projetos privados, página boa no celular, tokens seguros com revogação e expiração, e o cliente nunca vê finanças, observações internas ou dados de outros clientes. O artista controla quais atualizações e arquivos ficam visíveis.

## Decisões

### 1. Portfólio público em HTML do servidor (Blade), sem JavaScript
- Decisão adiada no documento de arquitetura (2.4, opção A) e confirmada agora. O Laravel monta `/@slug`, `/@slug/trabalhos/{id}` e `/@slug/imagens/{id}`, com meta tags Open Graph para a prévia de link no Discord, X e WhatsApp.
- Estilo embutido na página com a paleta do Artzen. Fonte do sistema (sem carregar fonte externa: LGPD e velocidade).
- Sem sessão e sem cookies (rotas fora do grupo `web`). Limite: 240 requisições por minuto por IP. CSP restritiva (`default-src 'none'; img-src 'self'`).
- O nginx manda `/@…` para o Laravel, exceto `/@vite`, `/@id` e `/@fs`, que são do Vite no desenvolvimento. O endereço `vite` é reservado.

### 2. Um perfil por workspace; trabalhos apontam para arquivos da biblioteca
- `portfolio_profiles`: `slug` único (minúsculas, números e hífens, 3 a 30 caracteres; CHECK no banco e lista de palavras reservadas), nome, biografia, foto, banner, redes sociais (até 8, só `http`/`https`) e `is_published`.
- `portfolio_items`: título, descrição, categoria, tags (mesma tabela de tags dos arquivos), destaque, `is_public`, posição e capa. Imagens extras em `portfolio_item_files`, em ordem.
- Não há upload separado: capa, foto e imagens vêm da biblioteca (envio direto pelo seletor). Só PNG, JPG, GIF e WEBP do mesmo workspace são aceitos (regra `WorkspaceImage` + FKs compostas).
- Ordenação por setas (acessível pelo teclado), não por arrastar.

### 3. Imagem pública só enquanto estiver em uso
- `/@slug/imagens/{id}` só entrega o arquivo se o perfil está publicado **e** o arquivo é a foto, o banner, ou capa/imagem de um trabalho público. Qualquer outro arquivo da biblioteca responde 404, mesmo sabendo o id.
- Despublicar ou tornar o trabalho privado corta o acesso na hora. A página usa `Cache-Control: no-cache`; as imagens, `max-age=60`.
- Excluir o arquivo da biblioteca tira ele do portfólio (foto, banner, capa e imagens extras viram vazios). Trabalho sem capa fica fora da página pública.

### 4. Links de acompanhamento: token de 48 caracteres, só o hash no banco
- Token aleatório de 48 caracteres (letras e números, ~285 bits). O banco guarda o SHA-256; o endereço completo aparece **uma única vez**, na criação. Vazamento do banco não revela links válidos.
- Validade escolhida na criação: 7, 30, 90 ou 365 dias, ou sem validade. Revogar é imediato; o link revogado continua na lista para histórico.
- Token desconhecido: 404. Revogado, expirado ou comissão excluída: 410 (código `gone`), para a tela dizer "peça um novo link".
- Acessos contados (`access_count`, `last_accessed_at`) para o artista saber se o cliente abriu. Limite: 60 requisições por minuto por IP.
- O portal é uma tela da SPA (`/portal/{token}`) que chama `GET /api/v1/portal/{token}` sem login. A página pede `noindex` e `no-referrer`, e as respostas saem com `no-store`.

### 5. O que o cliente vê (lista fechada, montada à mão)
- Título, status (com explicação curta), prazo, progresso, informações de entrega (`commissions.delivery_info`, campo novo), nome do artista e link do portfólio publicado.
- Atualizações marcadas como visíveis (`visible_to_client`, que já existia). Mudanças de status aparecem sempre, porque o status atual já é público, mas **sem a nota**, a não ser que o artista libere.
- Progresso = o mais recente entre as atualizações liberadas (uma nota privada com progresso não vaza).
- Arquivos da comissão marcados com `files.client_visible`. Prévia e download por `/api/v1/portal/{token}/files/{id}`, que confere token, comissão e liberação.
- Nunca sai: preço, pagamentos, observações internas, referências, e-mail do artista, nome do cliente, outros pedidos. O teste do portal procura esses valores na resposta.
- Duplicar uma comissão não copia as informações de entrega.

## Consequências
- O cliente não precisa de conta. Quem tiver o link vê o pedido; por isso a validade padrão é 30 dias e a tela avisa para não compartilhar.
- Página pública sem fonte Inter (usa a do sistema). Se o visual pedir, dá para servir a fonte do próprio Artzen depois.
- `APP_URL` precisa estar certo em produção: os links da página pública e a imagem do Open Graph usam endereço absoluto.
