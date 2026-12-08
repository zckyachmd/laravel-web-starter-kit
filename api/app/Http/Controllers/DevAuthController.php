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
            $groups = ['workspace' => [], 'security' => []];

            foreach ($screens as $key => $definition) {
                $groups[$definition['context'] ?? 'workspace'][$key] = $url($key);
            }

            return view('pages.auth.catalog', [
                'theme' => $theme,
                'groups' => $groups,
                'themeUrl' => $url('index', ['theme' => $theme === 'dark' ? 'light' : 'dark']),
            ]);
        }

        $definition = $screens[$screen];
        $state = $parameters['state'] ?? null;
        $feedback = in_array($state, ['google', 'apple', 'unavailable'], true) ? __('auth-screens.feedback.'.$state) : null;
        $link = static fn (string $key): array => [
            'label' => __('auth-screens.links.'.$key),
            'url' => $url(match ($key) {
                'register' => 'register',
                'change_email' => 'forgot-password',
                'recovery' => 'recovery-code',
                'authenticator' => 'two-factor',
                default => 'login',
            }),
        ];

        return view('pages.auth.screen', [
            'screen' => $screen,
            'fields' => $definition['fields'] ?? [],
            'context' => $definition['context'] ?? 'workspace',
            'message' => $definition['message'] ?? null,
            'feedback' => $feedback,
            'showAction' => $definition['action'] ?? true,
            'remember' => $definition['remember'] ?? false,
            'theme' => $theme,
            'previewUnavailable' => ! isset($definition['next']),
            'previewPasskeyUrl' => $screen === 'login' ? $url('passkey') : null,
            'previewNext' => isset($definition['next']) ? $url($definition['next']) : $url($screen, ['state' => 'unavailable']),
            'fieldLinks' => $screen === 'login' ? ['password' => ['label' => __('auth-screens.links.forgot'), 'url' => $url('forgot-password')]] : [],
            'backLink' => isset($definition['back']) ? $link($definition['back']) : null,
            'navigation' => isset($definition['link']) ? $link($definition['link']) : null,
            'prompt' => $definition['prompt'] ?? null,
            'providers' => in_array($screen, ['login', 'register'], true) ? [
                'google' => $url($screen, ['state' => 'google']),
                'apple' => $url($screen, ['state' => 'apple']),
            ] : [],
            'catalogUrl' => $url('index'),
            'themeUrl' => $url($screen, ['theme' => $theme === 'dark' ? 'light' : 'dark']),
        ]);
    }

    /** @return array<string, array{fields?: list<string>, context?: string, message?: string, action?: bool, remember?: bool, next?: string, back?: string, link?: string, prompt?: string}> */
    private static function screens(): array
    {
        return [
            'login' => ['fields' => ['login', 'password'], 'remember' => true, 'next' => 'two-factor', 'link' => 'register', 'prompt' => 'new_account'],
            'register' => ['fields' => ['name', 'email', 'new_password', 'password_confirmation'], 'next' => 'verify-email', 'link' => 'login', 'prompt' => 'existing_account'],
            'forgot-password' => ['fields' => ['email'], 'next' => 'forgot-sent', 'back' => 'back_to_login'],
            'forgot-sent' => ['message' => 'check_spam', 'action' => false, 'back' => 'change_email', 'link' => 'back_to_login'],
            'reset-password' => ['fields' => ['new_password', 'password_confirmation'], 'back' => 'back_to_login'],
            'verify-email' => ['context' => 'security', 'message' => 'check_spam', 'back' => 'back_to_login'],
            'confirm-password' => ['fields' => ['password'], 'context' => 'security', 'back' => 'cancel'],
            'passkey' => ['context' => 'security', 'back' => 'back_to_login'],
            'two-factor' => ['fields' => ['code'], 'context' => 'security', 'back' => 'back_to_login', 'link' => 'recovery', 'prompt' => 'no_authenticator'],
            'recovery-code' => ['fields' => ['recovery_code'], 'context' => 'security', 'back' => 'authenticator'],
        ];
    }
}
