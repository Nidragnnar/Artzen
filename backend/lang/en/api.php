<?php

// Default API error messages
return [
    'errors' => [
        'validation_failed' => 'The given data was invalid.',
        'unauthenticated' => 'You need to sign in.',
        'forbidden' => 'You are not allowed to perform this action.',
        'not_found' => 'Resource not found.',
        'gone' => 'This link is no longer active.',
        'method_not_allowed' => 'Method not allowed for this endpoint.',
        'csrf_token_mismatch' => 'Your session has expired. Please reload the page.',
        'too_many_requests' => 'Too many attempts. Please wait and try again.',
        'http_error' => 'The request could not be processed.',
        'service_unavailable' => 'Service temporarily unavailable.',
        'server_error' => 'Internal error. Please try again shortly.',
    ],
];
