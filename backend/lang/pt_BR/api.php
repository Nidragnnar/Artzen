<?php

// Mensagens padrão de erro da API
return [
    'errors' => [
        'validation_failed' => 'Os dados enviados são inválidos.',
        'unauthenticated' => 'Você precisa entrar na sua conta.',
        'forbidden' => 'Você não tem permissão para esta ação.',
        'not_found' => 'Recurso não encontrado.',
        'gone' => 'Este link não está mais ativo.',
        'method_not_allowed' => 'Método não permitido para este endereço.',
        'csrf_token_mismatch' => 'Sua sessão expirou. Recarregue a página.',
        'too_many_requests' => 'Muitas tentativas. Aguarde um pouco e tente de novo.',
        'http_error' => 'Não foi possível processar a requisição.',
        'service_unavailable' => 'Serviço temporariamente indisponível.',
        'server_error' => 'Erro interno. Tente novamente em instantes.',
    ],
];
