<?php

return [
    'protected_role' => 'Starter roles cannot be renamed, moved to another guard, or deleted.',
    'catalog_unknown' => 'Unknown catalog. Available: access.',
    'catalog_synced' => 'Access catalog synchronized. No user accounts were changed.',
    'key_required' => 'Configure APP_KEY before running the installer. Run php artisan key:generate only on a fresh environment.',
    'database_busy' => 'Another installer is preparing this database. Wait for it to finish, then retry.',
    'database_unavailable' => 'Could not lock the database for installation. Check that the configured database exists and is reachable, then retry.',
    'name' => 'Administrator full name',
    'username' => 'Administrator username',
    'email' => 'Administrator email',
    'password' => 'Administrator password',
    'password_confirmation' => 'Confirm administrator password',
    'created' => 'The initial administrator is ready. Sign in with the credentials you chose.',
    'public_only' => 'Public-only mode is ready. No administrator account was created.',
    'already_provisioned' => 'An initial administrator already exists. No account was changed.',
    'interactive_required' => 'Run php artisan app:install interactively to provision the first administrator.',
];
