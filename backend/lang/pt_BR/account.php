<?php

// Exportação e exclusão da conta (LGPD)
return [
    'export_wait' => 'Já existe uma exportação recente. Espere ela terminar ou tente de novo em :minutes minutos.',
    'export_gone' => 'Esta exportação expirou ou não está pronta.',
    'has_team' => 'Você é dono de estúdios com outros integrantes. Passe esses estúdios para outra pessoa da equipe, ou remova a equipe, antes de excluir a conta.',
    'stripe_unavailable' => 'Não foi possível cancelar a assinatura paga no Stripe agora. Tente de novo em alguns minutos.',
    'wrong_password' => 'A senha não confere.',
    // Senha, e-mail e verificação (ADR 0018)
    'reset_sent' => 'Se existir uma conta com esse e-mail, enviamos um link para criar uma nova senha. Confira também o spam.',
    'reset_invalid' => 'Este link para criar uma nova senha é inválido ou expirou. Peça outro.',
    'reset_done' => 'Senha criada. Entre com a nova senha.',
    'email_taken' => 'Este e-mail já é usado por outra conta.',
    'email_same' => 'Este já é o seu e-mail.',
    'verification_sent' => 'Enviamos o link de confirmação para :email.',
    'already_verified' => 'Seu e-mail já está confirmado.',
];
