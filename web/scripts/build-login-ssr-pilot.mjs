import { createHash, randomUUID } from 'node:crypto';
import { mkdir, mkdtemp, readFile, rename, rm, writeFile } from 'node:fs/promises';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import { build } from 'vite';

const root = fileURLToPath(new URL('../', import.meta.url));
const api = resolve(root, '../api');
const storage = resolve(api, process.env.LARAVEL_STORAGE_PATH || 'storage');
const artifact = join(storage, 'app/private/login-ssr-pilot.json');
const sha256 = (value) => createHash('sha256').update(value).digest('hex');
const manifestPath = join(api, 'public/build/manifest.json');
const manifest = sha256(await readFile(manifestPath));
const output = await mkdtemp(join(root, '.login-ssr-'));
const stage = artifact + '.' + randomUUID();

try {
    const chunks = await build({
        root, configFile: false, publicDir: false, logLevel: 'error',
        build: {
            ssr: fileURLToPath(new URL('./login-entry-ssr-template.tsx', import.meta.url)),
            outDir: output, emptyOutDir: true,
        },
    });
    const [result] = Array.isArray(chunks) ? chunks : [chunks];
    const entry = result.output.find((chunk) => chunk.type === 'chunk' && chunk.isEntry);
    if (!entry) throw new Error('Missing Login SSR entry');
    const { buildLoginBodyTemplates } = await import(pathToFileURL(join(output, entry.fileName)));
    const templates = Object.fromEntries(Object.entries(buildLoginBodyTemplates()).map(([locale, markup]) => {
        const html = '<div class="contents" data-login-ssr-body>' + markup + '</div>';
        return [locale, { html, sha256: sha256(html) }];
    }));

    if (manifest !== sha256(await readFile(manifestPath))) throw new Error('API assets changed during Login SSR generation');
    await mkdir(dirname(artifact), { recursive: true, mode: 0o750 });
    await writeFile(stage, JSON.stringify({ format: 1, manifest, templates }), { flag: 'wx', mode: 0o640 });
    await rename(stage, artifact);
    console.log('Built private Login SSR pilot artifact (no deployment or flag changes).');
} finally {
    await rm(output, { recursive: true, force: true });
    await rm(stage, { force: true });
}
