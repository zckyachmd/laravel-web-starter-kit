<?php

use Illuminate\Foundation\Vite;
use Illuminate\Foundation\ViteException;
use Symfony\Component\HttpFoundation\Response;

$profilePilot = request()->routeIs('account.profile.react');
$preferencesPilot = request()->routeIs('account.preferences.react');
$comparison = match (true) {
    $profilePilot => ['account.profile.title', 'account.profile.show'],
    $preferencesPilot => ['account.preferences.title', 'account.preferences.edit'],
    default => null,
};
$sessionsPage = request()->routeIs('account.security.sessions', 'account.security.sessions.confirm');
$passwordPage = request()->routeIs('account.password.edit');
$securityOverview = request()->routeIs('account.security');
$factorConfirmation = request()->routeIs('account.security.totp.disable.confirm', 'account.security.passkeys.remove.confirm');
$authenticatorSetup = request()->routeIs('account.security.totp.setup');
$passkeySetup = request()->routeIs('account.security.passkeys.create');
$recoveryPage = request()->routeIs('account.security.recovery', 'account.security.recovery.confirm');
$securityNotice = $securityOverview && in_array(session('status'), [
    'passkey-registered', 'passkey-renamed', 'passkey-deleted',
    'two-factor-authentication-enabled', 'two-factor-authentication-confirmed', 'two-factor-authentication-disabled',
    'recovery-codes-generated',
], true)
    ? session('status')
    : null;

$workspaceAssetsUnavailable ??= false;
$workspaceAssetTags = '';
if (! $workspaceAssetsUnavailable) {
    try {
        $vite = app(Vite::class);
        if ($sessionsPage || $securityOverview || $factorConfirmation || $recoveryPage || $authenticatorSetup || $passkeySetup) {
            $workspaceAssetTags .= $vite(['resources/css/pages/account/authenticator.css']);
        }
        if ($passwordPage || $securityOverview || $factorConfirmation || $recoveryPage || $authenticatorSetup || $passkeySetup) {
            $workspaceAssetTags .= $vite(['resources/css/layouts/auth.css']);
        }
        $workspaceAssetTags .= $vite(['resources/css/app.css', 'resources/css/layouts/admin.css', 'resources/css/pages/account/layout.css', 'resources/css/pages/account/profile.css', 'resources/css/pages/account/preferences.css', 'resources/js/workspace-react.js']);
    } catch (ViteException $exception) {
        report($exception);

        abort(response()->view('pages.workspace-react', ['workspaceAssetsUnavailable' => true], Response::HTTP_SERVICE_UNAVAILABLE, [
            'Cache-Control' => 'no-store, private',
        ]));
    }
}
?>
<!doctype html>
<html lang="<?= e(app()->getLocale()) ?>" data-density-options="comfortable compact" data-account-theme data-theme="<?= e(request()->attributes->get('account.theme') ?? 'system') ?>" data-palette="sand" data-accent="zinc" data-appearance-options="system light dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="robots" content="noindex">
    <title><?= e(__($comparison[0] ?? 'workspace.title')) ?></title>
    <?php if ($workspaceAssetsUnavailable) { ?>
        <?= view('pages.workspace.components.boot-unavailable-styles')->render() ?>
    <?php } else { ?>
        <?= view('partials.head.appearance')->render() ?>
        <?= view('partials.head.fonts')->render() ?>
        <?= $workspaceAssetTags ?>
    <?php } ?>
</head>
<body class="app-shell-page">
    <div id="workspace-app" data-brand="<?= e(config('app.name')) ?>"
        data-shell-url="<?= e(route('api.v1.account.profile-shell', absolute: false)) ?>"
        <?php if ($profilePilot) { ?> data-profile-pilot <?php } ?>
        <?php if ($preferencesPilot) { ?> data-preferences-pilot <?php } ?>
        <?php if ($sessionsPage) { ?> data-security-sessions <?php } ?>
        <?php if ($passwordPage) { ?> data-security-password <?php } ?>
        <?php if ($securityOverview) { ?> data-security-overview <?php } ?>
        <?php if ($securityNotice !== null) { ?> data-security-notice="<?= e($securityNotice) ?>" <?php } ?>
        <?php if ($factorConfirmation) { ?> data-security-factor-confirmation <?php } ?>
        <?php if ($authenticatorSetup) { ?> data-security-authenticator-setup <?php } ?>
        <?php if ($passkeySetup) { ?>
            data-security-passkey-setup
            data-passkey-options-url="<?= e(route('passkey.registration-options', absolute: false)) ?>"
            data-passkey-store-url="<?= e(route('passkey.store', absolute: false)) ?>"
            data-passkey-origin-allowed="<?= in_array(request()->getSchemeAndHttpHost(), config('passkeys.allowed_origins', []), true) ? 'true' : 'false' ?>"
        <?php } ?>
        <?php if ($recoveryPage) { ?> data-security-recovery <?php } ?>
        data-version="<?= e(config('app.version')) ?>"></div>
    <main id="workspace-boot" class="workspace-boot" aria-labelledby="workspace-boot-title">
        <section class="ds-state ds-state--centered workspace-boot__panel">
            <div class="ds-state__copy">
                <h1 id="workspace-boot-title" class="ui-heading ui-heading--title"><?= e(__($comparison[0] ?? 'workspace.title')) ?></h1>
                <p class="ui-text ui-text--base ui-text--muted"><?= e(__('workspace.boot_help')) ?></p>
                <noscript><p class="ui-text ui-text--base ui-text--muted"><?= e(__('workspace.javascript_required')) ?></p></noscript>
            </div>
            <div class="ds-state__actions">
                <a href="<?= e(request()->fullUrl()) ?>" class="ui-button ui-button--primary ui-button--lg"><?= e(__('workspace.boot_reload')) ?></a>
                <?php if ($comparison !== null) { ?>
                    <noscript><a href="<?= e(route($comparison[1])) ?>" class="ui-button ui-button--ghost ui-button--lg"><?= e(__($comparison[0])) ?></a></noscript>
                <?php } elseif (! request()->routeIs('dashboard')) { ?>
                    <a href="<?= e(route('dashboard', absolute: false)) ?>" class="ui-button ui-button--ghost ui-button--lg"><?= e(__('workspace.boot_dashboard')) ?></a>
                <?php } ?>
            </div>
        </section>
    </main>
</body>
</html>
