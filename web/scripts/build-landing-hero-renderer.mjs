import assert from 'node:assert/strict';
import { mkdtemp, rm } from 'node:fs/promises';
import { join } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import { createElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { build } from 'vite';

export async function buildLandingHeroRenderer() {
    const root = fileURLToPath(new URL('../', import.meta.url));
    // This is an isolated build-time entry, never part of either browser bundle.
    const output = await mkdtemp(join(root, '.landing-ssr-'));
    try {
        const chunks = await build({
            root, configFile: false, publicDir: false, logLevel: 'error',
            build: {
                ssr: fileURLToPath(new URL('../public/home/landing-intro.tsx', import.meta.url)),
                outDir: output, emptyOutDir: true,
            },
        });
        const [result] = Array.isArray(chunks) ? chunks : [chunks];
        const entry = result.output.find(chunk => chunk.type === 'chunk' && chunk.isEntry);
        assert.ok(entry);
        const { LandingHero } = await import(pathToFileURL(join(output, entry.fileName)));
        return copy => renderToStaticMarkup(createElement(LandingHero, { copy }));
    } finally {
        await rm(output, { recursive: true, force: true });
    }
}
