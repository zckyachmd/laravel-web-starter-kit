<!doctype html>
<html lang="<?= e(app()->getLocale()) ?>" data-theme="<?= e(request()->attributes->get('account.theme') ?? 'system') ?>" data-palette="sand" data-accent="zinc" data-appearance-options="system light dark" data-density-options="comfortable compact" data-account-theme="<?= e(route('account.preferences.appearance.update', absolute: false)) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="robots" content="noindex">
    <title><?= e(__('account.preferences.title')) ?></title>
    <?= view('partials.head.appearance')->render() ?>
    <?= view('partials.head.fonts')->render() ?>
    <?= app(\Illuminate\Foundation\Vite::class)(['resources/css/app.css', 'resources/css/layouts/admin.css', 'resources/css/pages/account/layout.css', 'resources/css/pages/account/preferences.css', 'resources/js/preferences-react.js']) ?>
</head>
<body class="app-shell-page">
    <div id="preferences-app" data-brand="<?= e(config('app.name')) ?>"
        data-shell-url="<?= e(route('api.v1.account.profile-shell', absolute: false)) ?>"
        data-dashboard-url="<?= e(route('dashboard', absolute: false)) ?>"
        data-version="<?= e(config('app.version')) ?>" data-help-url="<?= e(route('dashboard.help', absolute: false)) ?>"></div>
    <noscript><a href="<?= e(route('account.preferences.edit')) ?>"><?= e(__('account.preferences.title')) ?></a></noscript>
</body>
</html>
