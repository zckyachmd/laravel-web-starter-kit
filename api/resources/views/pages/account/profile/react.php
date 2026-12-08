<!doctype html>
<html lang="<?= e(app()->getLocale()) ?>" data-theme="<?= e(request()->attributes->get('account.theme') ?? 'system') ?>" data-palette="sand" data-accent="zinc">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= e(__('account.profile.title')) ?></title>
    <?= app(\Illuminate\Foundation\Vite::class)(['resources/css/app.css', 'resources/css/pages/account/layout.css', 'resources/js/profile-react.js']) ?>
</head>
<body>
    <div id="profile-app"></div>
    <noscript><a href="<?= e(route('account.profile.show')) ?>"><?= e(__('account.profile.title')) ?></a></noscript>
</body>
</html>
