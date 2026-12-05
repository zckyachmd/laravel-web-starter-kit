<?php

return [
    'catalog_description' => 'Choose the account flow you want to open.',
    'public_group' => 'Sign-in and recovery',
    'public_description' => 'Access, registration, and password reset.',
    'security_group' => 'Security checks',
    'security_description' => 'Verification steps before entering or continuing.',
    'catalog_back' => 'All screens',
    'appearance' => 'Switch appearance',
    'catalog' => 'Account access',
    'remember' => 'Remember me on this device',
    'or' => 'or',
    'workspace' => [
        'label' => 'Workspace',
        'title' => 'One place to access your workspace.',
        'note' => 'Use your registered account to open your workspace.',
    ],
    'security' => [
        'label' => 'Account security',
        'title' => 'Keep your account secure.',
        'note' => 'This step helps make sure only you can access your account.',
    ],
    'screens' => [
        'login' => [
            'title' => 'Sign in',
            'description' => 'Use your email or username to continue.',
            'action' => 'Sign in',
        ],
        'register' => [
            'title' => 'Create an account',
            'description' => 'Set up your account to start using the application.',
            'action' => 'Create account',
        ],
        'forgot-password' => [
            'title' => 'Forgot your password?',
            'description' => 'Enter your account email to request a reset link.',
            'action' => 'Request a reset link',
        ],
        'forgot-sent' => [
            'title' => 'Check your email',
            'description' => 'If the address is registered, we will send instructions for resetting your password.',
            'action' => '',
        ],
        'reset-password' => [
            'title' => 'Reset your password',
            'description' => 'Choose a new password you have not used before.',
            'action' => 'Save password',
        ],
        'verify-email' => [
            'title' => 'Verify your email address',
            'description' => 'Open the verification link from your email to continue.',
            'action' => 'Resend verification link',
        ],
        'confirm-password' => [
            'title' => 'Confirm your password',
            'description' => 'Enter your password again to continue with this sensitive action.',
            'action' => 'Confirm',
        ],
        'two-factor' => [
            'title' => 'Two-factor verification',
            'description' => 'Enter the code from your authenticator app to continue.',
            'action' => 'Verify',
        ],
        'recovery-code' => [
            'title' => 'Use a recovery code',
            'description' => 'Enter one of your unused account recovery codes.',
            'action' => 'Verify code',
        ],
    ],
    'fields' => [
        'username' => 'Username',
        'login' => 'Email or username',
        'name' => 'Full name',
        'email' => 'Email address',
        'password' => 'Password',
        'new_password' => 'New password',
        'password_confirmation' => 'Confirm password',
        'code' => 'Authenticator code',
        'recovery_code' => 'Recovery code',
    ],
    'hints' => [
        'new_password' => 'Choose a strong, unique password.',
        'code' => 'Enter or paste the six-digit code.',
        'recovery_code' => 'Each code can be used only once.',
    ],
    'prompts' => [
        'new_account' => 'New here?',
        'existing_account' => 'Already have an account?',
        'no_authenticator' => 'Can’t access your authenticator?',
    ],
    'links' => [
        'logout' => 'Sign out',
        'change_email' => 'Use a different email',
        'register' => 'Create an account',
        'forgot' => 'Forgot your password?',
        'login' => 'Sign in',
        'back_to_login' => 'Back to sign in',
        'cancel' => 'Cancel and go back',
        'recovery' => 'Use a recovery code',
        'authenticator' => 'Back to authenticator code',
    ],
    'messages' => [
        'verification_sent' => 'A new verification link was sent.',
        'form_error' => 'Check the following fields.',
        'check_spam' => 'If the message is not in your inbox, check spam before requesting a new link.',
    ],
    'providers' => [
        'google' => 'Continue with Google',
        'apple' => 'Continue with Apple',
    ],
    'feedback' => [
        'google' => 'Google sign-in is not available. Use your account credentials instead.',
        'apple' => 'Apple sign-in is not available. Use your account credentials instead.',
        'unavailable' => 'This action is not available right now.',
    ],
];
