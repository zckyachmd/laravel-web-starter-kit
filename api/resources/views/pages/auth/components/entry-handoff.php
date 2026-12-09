<?php

use Illuminate\Foundation\Vite;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Js;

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
    'action' => $action,
    'csrf' => csrf_token(),
    'status' => $status ?? null,
    'errors' => array_merge(...array_values($formErrors)),
    'errorHeading' => __('auth-screens.messages.form_error'),
    'passkey' => $screen === 'login' && Route::has('login.passkey')
        ? ['url' => route('login.passkey'), 'label' => __('auth-screens.passkey.title')]
        : null,
    'navigation' => isset($navigation) ? $navigation + ['prompt' => __('auth-screens.prompts.'.$prompt)] : null,
];
?>
<?= app(Vite::class)('resources/js/pages/auth/entry.js') ?>
<div class="contents" data-auth-entry="<?= e($screen) ?>" hidden></div>
<script type="application/json" id="auth-entry-data"><?= Js::encode($entryPage) ?></script>
