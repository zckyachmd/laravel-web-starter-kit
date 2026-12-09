import { createHash } from 'node:crypto';
import { access, readFile, rename, rm, writeFile } from 'node:fs/promises';
import { buildLandingHeroRenderer } from './build-landing-hero-renderer.mjs';

const path = new URL('../../api/bootstrap/cache/landing-hero.v2.json', import.meta.url);
const temporary = new URL(path.href + '.' + process.pid);
const manifest = new URL('../../api/public/build/manifest.json', import.meta.url);
const digest = value => createHash('sha256').update(value).digest('hex');
const manifestBytes = await readFile(manifest);
const assets = JSON.parse(manifestBytes);
for (const name of ['resources/js/react-users-pilot.js', 'resources/css/pages/public/home.css']) {
    const asset = assets?.[name]?.file;
    if (typeof asset !== 'string' || !/^assets\/[\w.-]+$/.test(asset)) throw new Error('Build the matching API assets first: ' + name);
    await access(new URL(asset, manifest));
}
const render = await buildLandingHeroRenderer({ section: true });

const copy = {
    label: '__LANDING_LABEL__', title: '__LANDING_TITLE__', description: '__LANDING_DESCRIPTION__',
};
const brandMark = '__LANDING_BRAND__';
const publicHero = render({ ...copy, signIn: null }, brandMark);
const signInHero = render({ ...copy, signIn: { href: '__LANDING_HREF__', label: '__LANDING_ACTION__' } }, brandMark);

try {
    await writeFile(temporary, JSON.stringify({
        version: 2,
        manifest: digest(manifestBytes),
        integrity: digest(publicHero + '\n' + signInHero),
        public: publicHero,
        signIn: signInHero,
    }), { flag: 'wx' });
    await rename(temporary, path);
} finally {
    await rm(temporary, { force: true });
}

console.log('Built optional landing hero for the current Vite manifest. No runtime Node or changes to deployment flags.');
