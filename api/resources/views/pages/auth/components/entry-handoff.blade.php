@php
    $editable = ['login', 'name', 'username', 'email'];
    $entryFields = [];
    foreach ($fields as $field) {
        $name = $field === 'new_password' ? 'password' : $field;
        $old = in_array($field, $editable, true) ? old($name) : null;
        $entryFields[$field] = [
            'label' => __('auth-screens.fields.'.$field),
            'value' => is_string($old) ? $old : null,
            'hint' => $field === 'new_password' ? __('auth-screens.hints.new_password') : null,
            'error' => $errors->first($name) ?: null,
            'link' => $fieldLinks[$field] ?? null,
        ];
    }

    $entryPage = [
        'screen' => $screen,
        'language' => app()->getLocale(),
        'fields' => $entryFields,
        'rememberLabel' => $screen === 'login' ? __('auth-screens.remember') : null,
        'submitLabel' => __($copy.'.action'),
    ];
@endphp
@vite('resources/js/pages/auth/entry.js')
<div class="contents" data-auth-entry="{{ $screen }}" hidden></div>
<script type="application/json" id="auth-entry-data">{!! \Illuminate\Support\Js::encode($entryPage) !!}</script>
