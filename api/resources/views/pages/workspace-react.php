<?php

use Illuminate\Foundation\Vite;

$securityEnabled = config('app.react_security') === true;
$sessionsPage = $securityEnabled && request()->routeIs('account.security.sessions', 'account.security.sessions.confirm');
$passwordPage = $securityEnabled && request()->routeIs('account.password.edit');
?>
<!doctype html>
<html lang="<?= e(app()->getLocale()) ?>" data-density-options="comfortable compact" data-account-theme data-theme="<?= e(request()->attributes->get('account.theme') ?? 'system') ?>" data-palette="sand" data-accent="zinc" data-appearance-options="system light dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="robots" content="noindex">
    <title><?= e(__('workspace.title')) ?></title>
    <?= view('partials.head.appearance')->render() ?>
    <?= view('partials.head.fonts')->render() ?>
    <?php if ($sessionsPage) { ?>
        <?= app(Vite::class)(['resources/css/pages/account/authenticator.css']) ?>
    <?php } ?>
    <?php if ($passwordPage) { ?>
        <?= app(Vite::class)(['resources/css/layouts/auth.css']) ?>
    <?php } ?>
    <?= app(Vite::class)(['resources/css/app.css', 'resources/css/layouts/admin.css', 'resources/css/pages/account/layout.css', 'resources/css/pages/account/profile.css', 'resources/css/pages/account/preferences.css', 'resources/js/workspace-react.js']) ?>
</head>
<body class="app-shell-page">
    <div id="workspace-app" data-brand="<?= e(config('app.name')) ?>"
        data-shell-url="<?= e(route('api.v1.account.profile-shell', absolute: false)) ?>"
        <?php if ($sessionsPage) { ?> data-security-sessions <?php } ?>
        <?php if ($passwordPage) { ?> data-security-password <?php } ?>
        data-version="<?= e(config('app.version')) ?>"></div>
    <noscript><?= e(__('workspace.javascript_required')) ?></noscript>
</body>
</html>
