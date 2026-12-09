@php
    $challengeField = $screen === 'two-factor' ? 'code' : 'recovery_code';
    $challengePage = [
        'name' => $challengeField,
        'label' => __('auth-screens.fields.'.$challengeField),
        'hint' => __('auth-screens.hints.'.$challengeField),
        'error' => $errors->first($challengeField) ?: null,
        'submit' => __($copy.'.action'),
    ];
@endphp
@vite('resources/js/pages/auth/login-challenge.js')
<div class="contents" data-auth-challenge-controls hidden></div>
<script type="application/json" id="auth-challenge-data">{!! \Illuminate\Support\Js::encode($challengePage) !!}</script>
