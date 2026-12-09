<?php

use Illuminate\Foundation\Vite;
use Illuminate\Support\Js;

$verificationPage = [
    'notice' => $verificationNotice,
    'errors' => $errors->all(),
    'errorHeading' => __('auth-screens.messages.form_error'),
    'csrf' => csrf_token(),
    'resend' => ['path' => route('verification.send', absolute: false), 'label' => __($copy.'.action')],
    'logout' => ['path' => route('logout', absolute: false), 'label' => __('auth-screens.links.logout')],
];
?>
<?= app(Vite::class)('resources/js/pages/auth/verify-email.js') ?>
<div class="contents" data-auth-verify-email-react hidden></div>
<script type="application/json" id="verify-email-page-data"><?= Js::encode($verificationPage) ?></script>
