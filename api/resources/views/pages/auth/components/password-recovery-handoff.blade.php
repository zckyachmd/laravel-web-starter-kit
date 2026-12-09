@php
    $editableFields = match ($screen) {
        'reset-password' => ['new_password', 'password_confirmation'],
        'forgot-password' => ['email'],
        default => [],
    };
    $recoveryFields = [];
    foreach ($editableFields as $field) {
        $name = $field === 'new_password' ? 'password' : $field;
        $recoveryFields[$field] = [
            'label' => __('auth-screens.fields.'.$field),
            'hint' => $field === 'new_password' ? __('auth-screens.hints.new_password') : null,
            'error' => $errors->first($name) ?: null,
        ];
    }

    $recoveryPage = [
        'screen' => $screen,
        'language' => app()->getLocale(),
        'fields' => $recoveryFields,
        'submitLabel' => $editableFields !== [] ? __($copy.'.action') : null,
        'body' => [
            'status' => $status ?? null,
            'message' => isset($message) ? __('auth-screens.messages.'.$message) : null,
            'errors' => $formErrors === [] ? [] : array_merge(...array_values($formErrors)),
            'errorHeading' => __('auth-screens.messages.form_error'),
            'request' => isset($recoveryLink) ? ['url' => $recoveryLink, 'label' => __($copy.'.action')] : null,
            'back' => $navigation ?? null,
        ],
    ];
@endphp
@vite('resources/js/pages/auth/password-recovery.js')
<script type="application/json" id="password-recovery-data">{!! \Illuminate\Support\Js::encode($recoveryPage) !!}</script>
