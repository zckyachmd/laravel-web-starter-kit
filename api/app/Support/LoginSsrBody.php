<?php

namespace App\Support;

use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Foundation\Vite;
use Illuminate\Http\Request;
use Illuminate\Support\HtmlString;

final class LoginSsrBody
{
    private const ARTIFACT = 'app/private/login-ssr-pilot.json';

    /** @param  array<string, mixed>  $page */
    public static function render(Request $request, array $page): ?HtmlString
    {
        if (config('app.auth_presentation_pilot') !== true
            || config('app.react_workspace') !== true
            || ! $request->isMethod('GET')
            || ! $request->routeIs('login')
            || $request->path() !== 'login'
            || ! class_exists(HTMLDocument::class)
            || app(Vite::class)->isRunningHot()) {
            return null;
        }

        return self::bind($page, $request);
    }

    private static function template(string $locale): ?string
    {
        $payload = @file_get_contents(storage_path(self::ARTIFACT), false, null, 0, 32_769);
        if ($payload === false || strlen($payload) > 32_768) {
            return null;
        }

        // Only read release-owned static markup; the hashes detect stale or damaged artifacts, not untrusted writes.
        $artifact = json_decode($payload, true, 8);
        $manifest = @hash_file('sha256', public_path('build/manifest.json'));
        $template = $artifact['templates'][$locale]['html'] ?? null;
        if (($artifact['format'] ?? null) !== 1 || $manifest === false
            || ($artifact['manifest'] ?? null) !== $manifest
            || ! is_string($template) || $template === ''
            || ($artifact['templates'][$locale]['sha256'] ?? null) !== hash('sha256', $template)) {
            return null;
        }

        return $template;
    }

    /** @param  array<string, mixed>  $page */
    private static function bind(array $page, Request $request): ?HtmlString
    {
        $identifier = $page['fields']['login'] ?? [];
        $password = $page['fields']['password'] ?? [];
        $language = $page['language'] ?? '';
        $error = $identifier['error'] ?? null;
        $csrf = $page['csrf'] ?? null;
        $status = $page['status'] ?? null;
        $origin = $request->getSchemeAndHttpHost();
        if (($page['screen'] ?? null) !== 'login' || ! in_array($language, ['en', 'id'], true)
            || ($page['action'] ?? null) !== $origin.'/login'
            || ! is_string($csrf) || $csrf !== $request->session()->token()
            || ($status !== null && ! is_string($status)) || ($page['errors'] ?? []) !== []
            || ($identifier['hint'] ?? null) !== null || ($identifier['link'] ?? null) !== null
            || ($password['hint'] ?? null) !== null || ($password['error'] ?? null) !== null
            || ($password['value'] ?? null) !== null
            || ($error !== null && ! is_string($error))) {
            return null;
        }

        $html = self::template($language);
        if ($html === null) {
            return null;
        }

        $document = HTMLDocument::createFromString($html, LIBXML_NOERROR, 'UTF-8');
        $body = $document->querySelector('[data-login-ssr-body]');
        $form = $body?->querySelector('form.auth-form[method="post"][action="/login"]');
        if (! $body || ! $form || $document->body?->children->length !== 1
            || $document->querySelectorAll('form')->length !== 1
            || $body->querySelectorAll('a')->length !== 3
            || $body->querySelector('script, iframe, template, object, embed, base, [formaction], [formmethod], [formtarget], [form], [target]') !== null
            || $form->querySelectorAll('input')->length !== 4
            || ! $form->querySelector('input#auth-password[type="password"][name="password"][autocomplete="current-password"][required]:not([value])')
            || $form->querySelectorAll('button[type="submit"]')->length !== 1) {
            return null;
        }

        // Bind into exact known text nodes and input attributes, never HTML or URL interpolation.
        foreach ([
            'label[for="auth-login"]' => $identifier['label'] ?? null,
            'label[for="auth-password"]' => $password['label'] ?? null,
            'button[type="submit"]' => $page['submitLabel'] ?? null,
        ] as $selector => $value) {
            $slot = $form->querySelector($selector);
            if (! $slot || ! is_string($value)) {
                return null;
            }
            $slot->replaceChildren($value);
        }
        $remember = $form->querySelector('.auth-remember');
        $checkbox = $remember?->querySelector('input[type="checkbox"][name="remember"][value="1"]:not([checked])');
        $token = $form->querySelector('input[type="hidden"][name="_token"][value="csrf-slot"]');
        $login = $form->querySelector('input#auth-login[type="text"][name="login"][autocomplete="username"][required]');
        $old = $identifier['value'] ?? '';
        if (! $remember || ! $checkbox || ! $token || ! $login || ! is_string($page['rememberLabel'] ?? null) || ! is_string($old)) {
            return null;
        }
        $fieldError = $form->querySelector('#auth-login-error[role="alert"]');
        $notice = $body->querySelector('[role="status"]');
        $noticeCopy = $notice?->querySelector('.ui-alert__content');
        $footer = $body->querySelector('.auth-footer');
        $prompt = $footer?->querySelector('span');
        if (! $fieldError || ! $notice || ! $noticeCopy || ! $footer || ! $prompt
            || ! self::link($form->querySelector('.auth-text-link'), $password['link'] ?? null, $origin, '/forgot-password')
            || ! self::link($body->querySelector('a.ui-button'), $page['passkey'] ?? null, $origin, '/login/passkey')
            || ! self::link($footer->querySelector('a.auth-link'), $page['navigation'] ?? null, $origin, '/register')) {
            return null;
        }
        if ($error === null) {
            $fieldError->remove();
            $login->removeAttribute('aria-invalid');
            $login->removeAttribute('aria-describedby');
        } else {
            $fieldError->replaceChildren($error);
        }
        if ($status === null) {
            $notice->remove();
        } else {
            $noticeCopy->replaceChildren($status);
        }
        if (($page['navigation'] ?? null) === null) {
            $footer->remove();
        } elseif (is_string($page['navigation']['prompt'] ?? null)) {
            $prompt->replaceChildren($page['navigation']['prompt']);
        } else {
            return null;
        }

        $remember->replaceChildren($checkbox, $page['rememberLabel']);
        $token->setAttribute('value', $csrf);
        $login->setAttribute('value', $old);

        return new HtmlString($document->saveHtml($body));
    }

    private static function link(?Element $anchor, mixed $link, string $origin, string $path): bool
    {
        if (! $anchor || $anchor->tagName !== 'A' || $anchor->getAttribute('href') !== $path) {
            return false;
        }
        if ($link === null) {
            $anchor->remove();

            return true;
        }
        // The compiled anchor already contains the allowlisted relative URL; never copy a presenter href into it.
        if (! is_array($link) || ($link['url'] ?? null) !== $origin.$path || ! is_string($link['label'] ?? null)) {
            return false;
        }
        $icon = $anchor->querySelector('svg');
        $anchor->replaceChildren(...($icon ? [$icon, $link['label']] : [$link['label']]));

        return true;
    }
}
