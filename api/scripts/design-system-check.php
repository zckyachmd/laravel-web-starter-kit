<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$repositoryRoot = dirname($root);
$registryPath = $repositoryRoot.'/docs/design-system/components.json';
$rulesPath = $repositoryRoot.'/docs/design-system/rules.json';
$exceptionsPath = $repositoryRoot.'/docs/design-system/exceptions.json';
$componentDir = $root.'/resources/views/components/ui';
$compositeDir = $root.'/resources/views/components/composite';
$viewDir = $root.'/resources/views';
$cssDir = $root.'/resources/css';
$findings = [];
$dynamicEnums = 0;

function readJsonFile(string $path): array
{
    $value = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

    return is_array($value) ? $value : [];
}

function report(string $rule, string $message): string
{
    return $rule.': '.$message;
}

function enumValuesFromSource(string $source, string $property): array
{
    if ($property === 'name') {
        preg_match_all('/@case\([\'\"]([^\'\"]+)[\'\"]\)/', $source, $matches);

        return array_values(array_unique($matches[1]));
    }

    $pattern = '/in_array\(\s*(?:\(string\)\s*)?\$'.preg_quote($property, '/').'\s*,\s*\[([^\]]*)\]/s';
    if (! preg_match($pattern, $source, $match)) {
        return [];
    }

    preg_match_all('/[\'\"]([^\'\"]+)[\'\"]|(?<![a-zA-Z_])([0-9]+)/', $match[1], $values, PREG_SET_ORDER);

    return array_map(static fn (array $value): string => (string) ($value[1] !== '' ? $value[1] : $value[2]), $values);
}

function contractEnumValues(array $components, array $contract): array
{
    if (isset($contract['valuesFrom'])) {
        [$component, $property] = explode('.', $contract['valuesFrom'], 2) + ['', ''];

        return $components[$component]['props'][$property]['values'] ?? [];
    }

    return $contract['values'] ?? [];
}

function bladeComponentFiles(string $directory): array
{
    $files = [];
    $entries = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));
    foreach ($entries as $entry) {
        if ($entry->isFile() && str_ends_with($entry->getFilename(), '.blade.php')) {
            $path = $entry->getPathname();
            $name = str_replace(DIRECTORY_SEPARATOR, '.', substr($path, strlen($directory) + 1, -strlen('.blade.php')));
            $files[$name] = $path;
        }
    }

    return $files;
}

function bladeFindings(string $source, string $label, array $components, int &$dynamicEnums, string $namespace = 'ui'): array
{
    $findings = [];
    preg_match_all('/<x-'.preg_quote($namespace, '/').'\.([a-z0-9-]+(?:\.[a-z0-9-]+)*)\b(.*?)(?:\/?>)/s', $source, $tags, PREG_SET_ORDER);

    foreach ($tags as $tag) {
        $name = $tag[1];
        $attributes = $tag[2];

        if (! isset($components[$name])) {
            $findings[] = report('DS-CMP-001', "{$label} uses unregistered x-{$namespace}.{$name}.");

            continue;
        }

        if (preg_match('/\bstyle\s*=/i', $attributes)) {
            $findings[] = report('DS-OVR-001', "{$label} adds inline style to x-{$namespace}.{$name}.");
        }

        if (preg_match('/\bclass\s*=\s*([\'\"])(.*?)\1/s', $attributes, $classMatch)) {
            $class = $classMatch[2];
            $palette = 'black|white|(?:slate|gray|zinc|neutral|stone|red|orange|amber|yellow|lime|green|emerald|teal|cyan|sky|blue|indigo|violet|purple|fuchsia|pink|rose)-\d{2,3}';
            if (preg_match('/(?:^|\s|:)!?(?:bg|text|border|ring|outline)-(?:'.$palette.')(?:\/(?:\d{1,3}|\[[^\]]+\]))?!?(?=\s|$)/', $class)
                || preg_match('/(?:^|\s)(?:bg|text|border|ring|outline)-\[[^\]]+\]/', $class)) {
                $findings[] = report('DS-OVR-001', "{$label} adds a raw color utility to x-{$namespace}.{$name}.");
            }
        }

        preg_match_all('/(?:^|\s)(:)?([a-zA-Z][a-zA-Z0-9_-]*)\s*=\s*([\'\"])(.*?)\3/s', $attributes, $attributesFound, PREG_SET_ORDER);
        foreach ($attributesFound as $attribute) {
            $isDynamic = $attribute[1] === ':';
            $property = $attribute[2];
            $contract = $components[$name]['props'][$property] ?? null;

            if (! is_array($contract) || ($contract['type'] ?? null) !== 'enum') {
                continue;
            }

            $allowed = contractEnumValues($components, $contract);
            if ($isDynamic) {
                $dynamicEnums++;

                continue;
            }

            if (! in_array($attribute[4], array_map('strval', $allowed), true)) {
                $findings[] = report('DS-API-001', "{$label} passes unsupported {$property}=\"{$attribute[4]}\" to x-{$namespace}.{$name}.");
            }
        }
    }

    return $findings;
}

try {
    $registry = readJsonFile($registryPath);
    $rules = readJsonFile($rulesPath);
    $exceptions = readJsonFile($exceptionsPath);
    $components = $registry['components'] ?? [];
    $ruleIds = array_column($rules['rules'] ?? [], 'id');
    $expectedFields = $registry['contract_fields'] ?? [];

    $compositeRegistry = readJsonFile($repositoryRoot.'/docs/design-system/composites.json');
    $composites = $compositeRegistry['components'] ?? [];

    foreach ([[$componentDir, $components], [$compositeDir, $composites]] as [$directory, $contracts]) {
        $sourceFiles = bladeComponentFiles($directory);
        $sourceNames = array_keys($sourceFiles);
        sort($sourceNames);
        $contractNames = array_keys($contracts);
        sort($contractNames);

        if ($sourceNames !== $contractNames) {
            $findings[] = report('DS-CMP-001', "Blade directory {$directory} and registry entries do not match exactly.");
        }

        foreach ($sourceFiles as $name => $path) {
            $source = (string) file_get_contents($path);

            if (! isset($contracts[$name])) {
                continue;
            }

            foreach ($expectedFields as $field) {
                if (! array_key_exists($field, $contracts[$name])) {
                    $findings[] = report('DS-CMP-001', "Contract for {$name} is missing {$field}.");
                }
            }

            foreach ($contracts[$name]['rules'] ?? [] as $ruleId) {
                if (! in_array($ruleId, $ruleIds, true)) {
                    $findings[] = report('DS-CMP-001', "Contract for {$name} references unknown rule {$ruleId}.");
                }
            }

            foreach ($contracts[$name]['props'] ?? [] as $property => $contract) {
                if (($contract['type'] ?? null) !== 'enum') {
                    continue;
                }

                $actual = enumValuesFromSource($source, $property);
                $expected = array_map('strval', contractEnumValues($contracts, $contract));
                sort($actual);
                sort($expected);

                if ($actual !== $expected) {
                    $findings[] = report('DS-API-001', "Registry enum for {$name}.{$property} differs from source validation.");
                }
            }
        }
    }

    $allViews = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($viewDir, FilesystemIterator::SKIP_DOTS));
    foreach ($allViews as $path) {
        if (! $path->isFile() || ! str_ends_with($path->getFilename(), '.blade.php')) {
            continue;
        }

        $label = substr($path->getPathname(), strlen($root) + 1);
        $source = (string) file_get_contents($path->getPathname());
        $findings = [...$findings, ...bladeFindings($source, $label, $components, $dynamicEnums)];
        $findings = [...$findings, ...bladeFindings($source, $label, $composites, $dynamicEnums, 'composite')];
    }

    $tokenPath = $root.'/'.$registry['token_source'];
    $tokenCss = (string) file_get_contents($tokenPath);
    $property = '(?<![a-zA-Z0-9_-])(--[a-zA-Z0-9_-]+)\s*:';
    preg_match_all('/'.$property.'/', $tokenCss, $tokenDeclarations);
    $canonical = array_fill_keys($tokenDeclarations[1], true);
    $known = $canonical;
    $styles = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($cssDir, FilesystemIterator::SKIP_DOTS)) as $file) {
        if (! $file->isFile() || $file->getExtension() !== 'css') {
            continue;
        }

        $path = $file->getPathname();
        $source = (string) file_get_contents($path);
        $styles[$path] = $source;
        preg_match_all('/'.$property.'/', $source, $rulesInFile);
        foreach ($rulesInFile[1] as $name) {
            $known[$name] = true;
            if ($path !== $tokenPath && isset($canonical[$name])) {
                $findings[] = report('DS-TOK-001', "{$name} is a foundation token and must be defined in {$registry['token_source']}.");
            }
        }
        if ($path !== $tokenPath && preg_match('/(?::root[^{}]*|@theme[^{}]*)\{[^{}]*'.$property.'/s', $source)) {
            $findings[] = report('DS-TOK-001', 'Root CSS custom properties belong in the foundation token file.');
        }
    }

    foreach ($styles as $path => $source) {
        preg_match_all('/var\(\s*(--[a-zA-Z0-9_-]+)/', $source, $references);
        foreach (array_unique($references[1]) as $name) {
            if (! isset($known[$name])) {
                $findings[] = report('DS-TOK-001', "{$name} is referenced but not declared: ".substr($path, strlen($root) + 1));
            }
        }
    }

    foreach ($exceptions['exceptions'] ?? [] as $exception) {
        foreach (['id', 'owner', 'scope', 'reason', 'evidence', 'review_by', 'expiry_or_promotion'] as $field) {
            if (empty($exception[$field])) {
                $findings[] = report('DS-EXT-001', 'An exception record is missing '.$field.'.');
            }
        }
    }

    $fixtures = [
        'valid.blade.php' => [],
        'unregistered.blade.php' => ['DS-CMP-001'],
        'invalid-enum.blade.php' => ['DS-API-001'],
        'override.blade.php' => array_fill(0, 7, 'DS-OVR-001'),
        'composite-valid.blade.php' => [],
        'composite-invalid.blade.php' => ['DS-CMP-001', 'DS-CMP-001', 'DS-API-001', 'DS-OVR-001'],
    ];
    foreach ($fixtures as $fixture => $expected) {
        $dynamicFixtureEnums = 0;
        $namespace = str_starts_with($fixture, 'composite-') ? 'composite' : 'ui';
        $contracts = $namespace === 'composite' ? $composites : $components;
        $result = bladeFindings((string) file_get_contents($root.'/tests/Fixtures/design-system/'.$fixture), 'fixture '.$fixture, $contracts, $dynamicFixtureEnums, $namespace);
        $actual = array_map(static fn (string $finding): string => strtok($finding, ':'), $result);
        sort($actual);
        sort($expected);

        if ($actual !== $expected) {
            $findings[] = report('DS-CMP-001', "Fixture {$fixture} expected [".implode(', ', $expected).'] and returned ['.implode(', ', $actual).'].');
        }
    }
} catch (Throwable $exception) {
    $findings[] = report('DS-CMP-001', 'Checker could not complete: '.$exception->getMessage());
}

if ($findings !== []) {
    fwrite(STDERR, implode(PHP_EOL, array_unique($findings)).PHP_EOL);
    exit(1);
}

fwrite(STDOUT, sprintf(
    "Design system checks passed: %d/%d primitive contracts and %d/%d composite contracts; token references resolved; literal component usages registered; passing and failing fixtures verified; %d dynamic enum binding(s) rely on component source validation.\n",
    count($components),
    count(bladeComponentFiles($componentDir)),
    count($composites),
    count(bladeComponentFiles($compositeDir)),
    $dynamicEnums,
));
