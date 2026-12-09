<?php

namespace App\Support;

use Illuminate\Foundation\Vite;

class LandingHeroBuild
{
    /**
     * @param  array{label: string, title: string, description: string, signIn: array{href: string, label: string}|null}  $page
     */
    public function bind(array $page): ?string
    {
        if (app(Vite::class)->isRunningHot()) {
            return null;
        }

        $path = app()->bootstrapPath('cache/landing-hero.v1.json');
        if (! is_file($path)) {
            return null;
        }

        $json = @file_get_contents($path, length: 4097);
        if ($json === false || strlen($json) > 4096) {
            return null;
        }

        $build = json_decode($json, associative: true);
        if (! is_array($build) || ($build['version'] ?? null) !== 1
            || ! is_string($build['manifest'] ?? null) || ! is_string($build['integrity'] ?? null)
            || ! is_string($build['public'] ?? null) || ! is_string($build['signIn'] ?? null)
            || ! hash_equals($build['integrity'], hash('sha256', $build['public']."\n".$build['signIn']))) {
            return null;
        }

        $manifest = @hash_file('sha256', public_path('build/manifest.json'));
        if ($manifest === false || ! hash_equals($build['manifest'], $manifest)) {
            return null;
        }

        $slots = [
            '__LANDING_LABEL__' => e($page['label']),
            '__LANDING_TITLE__' => e($page['title']),
            '__LANDING_DESCRIPTION__' => e($page['description']),
        ];
        if ($page['signIn'] !== null) {
            $slots['__LANDING_HREF__'] = e($page['signIn']['href']);
            $slots['__LANDING_ACTION__'] = e($page['signIn']['label']);
        }

        $template = $page['signIn'] === null ? $build['public'] : $build['signIn'];
        preg_match_all('/__LANDING_[A-Z_]+__/', $template, $tokens);
        $found = $tokens[0];
        $expected = array_keys($slots);
        sort($found);
        sort($expected);

        return $found === $expected ? strtr($template, $slots) : null;
    }
}
