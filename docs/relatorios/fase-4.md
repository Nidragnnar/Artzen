# Relatório — Fase 4: portfólio e portal do cliente

Data: 2026-12-19. Critério da especificação: *o artista consegue apresentar trabalhos e permitir acompanhamento seguro dos pedidos.* — **atendido**: trabalhos públicos e privados → página `/@nome` aberta por um visitante sem conta → despublicada some na hora; link de acompanhamento → cliente sem conta vê só o liberado → link revogado para de funcionar. Verificado por teste ponta a ponta no computador e no celular.

Decisões técnicas em [ADR 0010](../adr/0010-fase-4-portfolio-e-portal.md).

## O que foi implementado

### Backend
- **Tabelas:** `portfolio_profiles`, `portfolio_items`, `portfolio_item_files`, `commission_share_links`; colunas `files.client_visible` e `commissions.delivery_info`.
- **API do portfólio (8 rotas):** perfil (ver/salvar), trabalhos (listar, criar, ver, editar, excluir, reordenar).
- **Página pública (3 rotas, HTML do servidor):** perfil com galeria, destaques e filtro por categoria/tag; página do trabalho; imagens só quando estão em uso no portfólio publicado. Open Graph para prévia de link.
- **Links de acompanhamento (3 rotas):** criar (endereço mostrado uma vez), listar, revogar. Validade de 7/30/90/365 dias ou sem validade.
- **Portal (2 rotas, sem login):** dados do pedido e arquivos liberados.
- **Visibilidade:** mostrar/esconder atualização no portal; liberar arquivo da comissão no portal.
- Histórico: publicar/despublicar portfólio, criar/revogar link.

### Frontend
- Menu com **Portfólio**.
- **Portfólio:** galeria com setas de ordem, selos de Destaque e Privado; janela do trabalho (capa, outras imagens, título, categoria, tags, descrição, público, destaque); seletor de imagens da biblioteca com envio direto; formulário da página pública (endereço, nome, biografia, foto, banner, redes sociais, publicar) e botão "Ver página pública".
- **Comissão:** cartão "Portal do cliente" (criar, copiar, abrir, revogar, ver acessos); "Mostrar ao cliente" nas atualizações (com olho para alternar depois); campo "Informações de entrega".
- **Arquivos:** opção "Liberar no portal do cliente" e selo "Cliente vê".
- **Portal do cliente** (`/portal/…`): status com explicação, progresso, prazo, entrega, prévias, downloads, atualizações e validade do link; telas para link inexistente e link desativado.
- No celular os avisos (toasts) passaram para o topo: embaixo cobriam o botão Salvar no fim dos formulários.

## Verificação

| O quê | Resultado |
|---|---|
| Pest (backend) | 135 testes, 665 verificações, todos passando (15 novos) |
| Larastan / Pint | sem erros |
| Vitest (frontend) | 46 testes passando (2 novos) |
| Tipagem, lint, build | sem erros |
| Playwright | 24 de 24 (4 novos: portal e portfólio, no computador e no celular) |

Os testes cobrem, entre outros:
- o portal não traz preço, pagamentos, nota interna, nota da mudança de status, arquivo não liberado, nome do cliente nem e-mail do artista;
- arquivo não liberado, de outra comissão ou de outro estúdio dá 404 pelo portal;
- link revogado, expirado ou de comissão excluída dá 410; token inventado dá 404;
- o banco guarda só o hash do token;
- imagem de trabalho privado ou fora do portfólio dá 404 na página pública; despublicado dá 404;
- endereço reservado, inválido ou já usado é recusado; link `javascript:` nas redes é recusado;
- imagem de outro estúdio ou PSD não pode ser capa;
- outro estúdio não lê, edita, apaga nem reordena trabalhos, e não vê nem revoga links;
- a página pública não cria cookie.

## Problemas encontrados e corrigidos durante a fase
- A regra nova do nginx para `/@nome` capturava os caminhos internos do Vite (`/@vite/client`) e deixava o app em branco. Ajustada; `vite` virou endereço reservado.
- A página pública ficava 60 s em cache: despublicar não valia na hora para quem já tinha aberto. Agora ela é sempre conferida com o servidor.
- No celular, o aviso de "salvo" cobria o botão Salvar.
- Rodapé da página pública colado na galeria.

## Não testado / limitações
- Celular só por emulação; leitor de tela não testado.
- Prévia de link no Discord/WhatsApp não testada de verdade (precisa de endereço público); só conferi as meta tags.
- Página pública usa a fonte do sistema, não a Inter do app.
- Imagens são servidas no tamanho original (sem miniaturas). Para pixel art pequena isso é bom; ilustrações grandes podem pesar no celular. **Feito depois:** miniaturas WebP ([ADR 0019](../adr/0019-estudios-reabrir-planilha-miniaturas-ingles.md)).
- Não há domínio próprio nem endereço `artzen.com/@nome` de produção: depende do `APP_URL`.
- O cliente não pode comentar nem aprovar pelo portal (não estava na especificação).
- Limite de portal/portfólio por plano (Free x Pro) fica para a Fase 5.
