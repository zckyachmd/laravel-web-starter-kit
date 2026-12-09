<?php

use Illuminate\Foundation\Vite;
use Illuminate\Support\Js;

$passkeyPage = [
    'label' => __('auth-screens.passkey.continue'),
    'password' => [
        'path' => route('login', absolute: false),
        'label' => __('auth-screens.passkey.use_password'),
    ],
];
?>
<div class="contents" data-auth-passkey-navigation hidden></div>
<script type="application/json" id="passkey-sign-in-data"><?= Js::encode($passkeyPage) ?></script>
<?= app(Vite::class)(['resources/js/pages/auth/passkey-sign-in.js', 'resources/js/pages/auth/factors.js']) ?>
