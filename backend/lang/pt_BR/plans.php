<?php

// Mensagens de limite e recurso por plano
return [
    'limit' => [
        'active_commissions' => 'Seu plano permite até :limit comissões ativas. Conclua, entregue ou cancele uma, ou conheça o plano Pro.',
        'clients' => 'Seu plano permite até :limit clientes. Conheça o plano Pro para cadastrar mais.',
        'storage_mb' => 'O armazenamento do seu plano (:limit MB) acabou. Apague arquivos ou conheça o plano Pro.',
        'portfolio_items' => 'Seu plano permite até :limit trabalhos no portfólio. Conheça o plano Pro para publicar mais.',
        'members' => 'Seu plano permite até :limit integrantes.',
        'workspaces' => 'No plano Free você pode ter :limit estúdio próprio. Assine o Pro ou o Studio no estúdio que você já tem para criar outro.',
        'owned_workspaces' => 'Você chegou ao máximo de :limit estúdios próprios.',
    ],
    'feature' => [
        'client_portal' => 'Links de acompanhamento para clientes fazem parte do plano Pro.',
        'finance_annual' => 'O relatório anual faz parte do plano Pro.',
        'portfolio_custom' => 'O banner do portfólio faz parte do plano Pro.',
        'team' => 'Convidar integrantes para a equipe faz parte do plano Studio.',
    ],
    'highlight' => [
        'client_portal' => 'Links de acompanhamento para clientes',
        'finance_annual' => 'Relatório financeiro anual',
        'portfolio_custom' => 'Portfólio com banner e sem a marca Artzen',
        'team' => 'Convites e permissões por integrante',
    ],
    'trial_unavailable' => 'O teste grátis já foi usado neste estúdio ou não está disponível.',
    'manage_in_stripe' => 'Assinaturas pagas com cartão são gerenciadas em "Gerenciar assinatura".',
    'stripe_unavailable' => 'Pagamento online indisponível no momento.',
    'already_subscribed' => 'Este estúdio já tem uma assinatura paga. Use "Gerenciar assinatura".',
    'nothing_to_cancel' => 'Não há assinatura ativa para cancelar.',
    'team' => [
        'already_member' => 'Essa pessoa já faz parte da equipe.',
        'already_invited' => 'Já existe um convite em aberto para este e-mail.',
        'invalid' => 'Este convite não é mais válido. Peça um novo a quem convidou.',
        'other_email' => 'Este convite foi enviado para :email. Entre com essa conta para aceitar.',
        'owner_only' => 'Só o dono do estúdio pode convidar, alterar ou remover administradores.',
        'not_self' => 'Você não pode alterar o próprio acesso.',
        'owner_fixed' => 'O dono do estúdio não pode ser alterado nem removido.',
        'owner_cannot_leave' => 'O dono não pode sair do próprio estúdio. Passe o estúdio para outra pessoa antes.',
        'transfer_owner_only' => 'Só o dono pode passar o estúdio para outra pessoa.',
    ],
];
