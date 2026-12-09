@php
    $editableFields = $screen === 'reset-password' ? ['new_password', 'password_confirmation'] : ['email'];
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
        'submitLabel' => __($copy.'.action'),
    ];
@endphp
@vite('resources/js/pages/auth/password-recovery.js')
<div class="contents" data-password-recovery-controls="{{ $screen }}" hidden></div>
<script type="application/json" id="password-recovery-data">{!! \Illuminate\Support\Js::encode($recoveryPage) !!}</script>
