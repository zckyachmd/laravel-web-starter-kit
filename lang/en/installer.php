<?php

return [
    'key_required' => 'Configure APP_KEY before running the installer. Run php artisan key:generate only on a fresh environment.',
    'name' => 'Administrator full name',
    'username' => 'Administrator username',
    'email' => 'Administrator email',
    'password' => 'Administrator password',
    'password_confirmation' => 'Confirm administrator password',
    'created' => 'The initial administrator is ready. Sign in with the credentials you chose.',
    'already_provisioned' => 'An initial administrator already exists. No account was changed.',
    'interactive_required' => 'Run php artisan app:install interactively to provision the first administrator.',
];
