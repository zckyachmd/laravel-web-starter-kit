<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DevAuthController
{
    public function __invoke(Request $request, string $screen = 'login'): View
    {
        abort_unless(app()->environment(['local', 'testing']), 404);

        $screens = self::screens();
        abort_unless($screen === 'index' || isset($screens[$screen]), 404);

        $parameters = $request->query->all();
        $theme = in_array($parameters['theme'] ?? null, ['light', 'dark'], true) ? $parameters['theme'] : 'system';
        $base = ['lang' => app()->getLocale(), 'theme' => $theme];
        $url = static fn (string $name, array $extra = []): string => route('dev.auth', ['screen' => $name, ...$base, ...$extra]);

        if ($screen === 'index') {
            return view('pages.auth.catalog', [
                'theme' => $theme,
                'screens' => array_map($url, array_keys($screens)),
                'keys' => array_keys($screens),
            ]);
        }

        $definition = $screens[$screen];
        $state = $parameters['state'] ?? null;
        $feedback = in_array($state, ['google', 'apple', 'unavailable'], true) ? __('auth-screens.feedback.'.$state) : null;
        $navigation = array_map(static fn (string $key): array => [
            'label' => __('auth-screens.links.'.$key),
            'url' => $url(match ($key) {
                'register' => 'register',
                'forgot' => 'forgot-password',
                'recovery' => 'recovery-code',
                'authenticator' => 'two-factor',
                default => 'login',
            }),
        ], $definition['links'] ?? []);

        return view('pages.auth.screen', [
            'screen' => $screen,
            'fields' => $definition['fields'] ?? [],
            'context' => $definition['context'] ?? 'workspace',
            'message' => $definition['message'] ?? null,
            'feedback' => $feedback,
            'showAction' => $definition['action'] ?? true,
            'remember' => $definition['remember'] ?? false,
            'theme' => $theme,
            'previewNext' => isset($definition['next']) ? $url($definition['next']) : $url($screen, ['state' => 'unavailable']),
            'fieldLinks' => $screen === 'login' ? ['password' => ['label' => __('auth-screens.links.forgot'), 'url' => $url('forgot-password')]] : [],
            'navigation' => $navigation,
            'providers' => in_array($screen, ['login', 'register'], true) ? [
                'google' => $url($screen, ['state' => 'google']),
                'apple' => $url($screen, ['state' => 'apple']),
            ] : [],
            'catalogUrl' => $url('index'),
            'themeUrl' => $url($screen, ['theme' => $theme === 'dark' ? 'light' : 'dark']),
        ]);
    }

    /** @return array<string, array{fields?: list<string>, context?: string, message?: string, action?: bool, remember?: bool, next?: string, links?: list<string>}> */
    private static function screens(): array
    {
        return [
            'login' => ['fields' => ['login', 'password'], 'remember' => true, 'next' => 'two-factor', 'links' => ['register']],
            'register' => ['fields' => ['name', 'email', 'new_password', 'password_confirmation'], 'next' => 'verify-email', 'links' => ['login']],
            'forgot-password' => ['fields' => ['email'], 'next' => 'forgot-sent', 'links' => ['back_to_login']],
            'forgot-sent' => ['message' => 'check_spam', 'action' => false, 'links' => ['forgot', 'back_to_login']],
            'reset-password' => ['fields' => ['new_password', 'password_confirmation'], 'links' => ['back_to_login']],
            'verify-email' => ['message' => 'check_spam', 'links' => ['back_to_login']],
            'confirm-password' => ['fields' => ['password'], 'context' => 'security', 'links' => ['cancel']],
            'two-factor' => ['fields' => ['code'], 'context' => 'security', 'links' => ['recovery', 'back_to_login']],
            'recovery-code' => ['fields' => ['recovery_code'], 'context' => 'security', 'links' => ['authenticator']],
        ];
    }
}
