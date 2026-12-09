<?php

use Illuminate\Foundation\Vite;
use Illuminate\Support\Js;

$challengeField = $screen === 'two-factor' ? 'code' : 'recovery_code';
$challengePage = [
    'name' => $challengeField,
    'label' => __('auth-screens.fields.'.$challengeField),
    'hint' => __('auth-screens.hints.'.$challengeField),
    'error' => $errors->first($challengeField) ?: null,
    'submit' => __($copy.'.action'),
    'action' => $action,
    'csrf' => csrf_token(),
    'status' => $status ?? null,
    'errors' => array_merge(...array_values($formErrors)),
    'errorHeading' => __('auth-screens.messages.form_error'),
    'navigation' => $navigation + ['ariaLabel' => __('auth-screens.links.verification_navigation')],
];
?>
<?= app(Vite::class)('resources/js/pages/auth/login-challenge.js') ?>
<div class="contents" data-auth-challenge-controls hidden></div>
<script type="application/json" id="auth-challenge-data"><?= Js::encode($challengePage) ?></script>
