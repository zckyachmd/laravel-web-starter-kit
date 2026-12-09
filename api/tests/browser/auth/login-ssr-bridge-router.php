<?php

use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Loopback-only PHP CLI-server router for the disposable bridge test. Never loaded by Laravel routes.
$artifactDir = getenv('LOGIN_SSR_TEST_ARTIFACTS');
if (PHP_SAPI !== 'cli-server' || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1' || ! $artifactDir) {
    http_response_code(404);

    return;
}

$root = dirname(__DIR__, 3);
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (preg_match('~^/build/assets/[A-Za-z0-9._-]+$~', (string) $path) && is_file($root.'/public'.$path)) {
    return false;
}

require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$request = Request::capture();
$page = null;

if ($request->isMethod('GET') && $request->path() === 'login') {
    $app->booted(static function () use ($app, &$page): void {
        $app['view']->composer('pages.auth.screen', static function (View $view) use (&$page): void {
            $page = $view->getData()['loginPage'] ?? null;
        });
    });
}

$kernel = $app->make(Kernel::class);
$response = $kernel->handle($request);

if (is_array($page) && $response->isOk()) {
    $body = bindLoginBridge($page, $request, $artifactDir);
    if ($body !== null) {
        $document = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR, 'UTF-8');
        $fallback = $document->querySelector('[data-auth-entry-fallback]');
        if ($fallback) {
            $fallback->replaceChildren($document->importNode($body, true));
            $response->setContent($document->saveHtml());
            $response->headers->set('X-Login-SSR-Proof', 'bound');
        }
    }
}

$response->send();
$kernel->terminate($request, $response);

function bindLoginBridge(array $page, Request $request, string $artifactDir): ?Element
{
    $identifier = $page['fields']['login'] ?? [];
    $password = $page['fields']['password'] ?? [];
    $language = $page['language'] ?? '';
    $error = $identifier['error'] ?? null;
    $csrf = $page['csrf'] ?? null;
    if (($page['screen'] ?? null) !== 'login' || ! in_array($language, ['en', 'id'], true)
        || ($page['action'] ?? null) !== $request->getSchemeAndHttpHost().'/login'
        || ! is_string($csrf) || $csrf !== $request->session()->token()
        || ($page['status'] ?? null) !== null || ($page['errors'] ?? []) !== []
        || ($page['passkey'] ?? null) !== null || ($page['navigation'] ?? null) !== null
        || ($identifier['hint'] ?? null) !== null || ($identifier['link'] ?? null) !== null
        || ($password['hint'] ?? null) !== null || ($password['error'] ?? null) !== null
        || ($password['value'] ?? null) !== null || ($password['link'] ?? null) !== null
        || ($error !== null && ! is_string($error))) {
        return null;
    }

    $fixture = $artifactDir.'/'.$language.'-'.($error === null ? 'ready' : 'error').'.html';
    $html = is_file($fixture) ? file_get_contents($fixture) : false;
    if ($html === false) {
        return null;
    }
    $document = HTMLDocument::createFromString($html, LIBXML_NOERROR, 'UTF-8');
    $form = $document->querySelector('form[method="post"][action="/login"]');
    if (! $form) {
        return null;
    }

    // Bind into exact known text nodes and input attributes, never HTML or URL interpolation.
    foreach ([
        'label[for="auth-login"]' => $identifier['label'] ?? null,
        'label[for="auth-password"]' => $password['label'] ?? null,
        'button[type="submit"]' => $page['submitLabel'] ?? null,
        ...($error === null ? [] : ['#auth-login-error' => $error]),
    ] as $selector => $value) {
        $slot = $form->querySelector($selector);
        if (! $slot || ! is_string($value)) {
            return null;
        }
        $slot->replaceChildren($value);
    }
    $remember = $form->querySelector('.auth-remember');
    $checkbox = $remember?->querySelector('input[name="remember"]');
    $token = $form->querySelector('input[type="hidden"][name="_token"]');
    $login = $form->querySelector('input#auth-login[name="login"]');
    $old = $identifier['value'] ?? '';
    if (! $remember || ! $checkbox || ! $token || ! $login || ! is_string($page['rememberLabel'] ?? null) || ! is_string($old)) {
        return null;
    }
    $remember->replaceChildren($checkbox, $page['rememberLabel']);
    $token->setAttribute('value', $csrf);
    $login->setAttribute('value', $old);

    return $form;
}
