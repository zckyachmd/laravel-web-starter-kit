<?php

return [
    'reference' => 'Request reference',
    401 => [
        'title' => 'Authentication required.',
        'description' => 'Return to the home page and sign in to continue.',
    ],
    402 => [
        'title' => 'Payment required',
        'description' => 'This page needs a payment before you can continue.',
    ],
    403 => [
        'title' => 'Access denied',
        'description' => 'Your account does not have access to this page.',
    ],
    404 => [
        'title' => 'Page not found',
        'description' => 'The page may have moved or the link may be incomplete.',
    ],
    419 => [
        'title' => 'This page has expired',
        'description' => 'Open a fresh page and enter your information again. Your previous submission will not be repeated.',
    ],
    429 => [
        'title' => 'Too many requests',
        'description' => 'Wait a moment before trying again.',
    ],
    500 => [
        'title' => 'Something went wrong',
        'description' => 'We couldn’t complete your request. Try again later.',
    ],
    503 => [
        'title' => 'Temporarily unavailable',
        'description' => 'The application is temporarily unavailable. Please try again in a few moments.',
    ],
    '4xx' => [
        'title' => 'We couldn\'t open this page',
        'description' => 'Check the link or return to the home page.',
    ],
    '5xx' => [
        'title' => 'Something went wrong',
        'description' => 'We couldn’t complete your request. Try again later.',
    ],
];
