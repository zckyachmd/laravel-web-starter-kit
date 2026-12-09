import { useEffect } from 'react';
import { hydrateRoot } from 'react-dom/client';

export type LandingPage = {
    label: string;
    title: string;
    description: string;
    signIn: { href: string; label: string } | null;
};

const signInClass = 'ui-button ui-button--primary ui-button--lg';

export function LandingHero({ copy }: { copy: LandingPage }) {
    return <>
        <div className="public-hero__intro">
            <span className="public-hero__label"><span aria-hidden="true" />{copy.label}</span>
            <h1 id="landing-title">{copy.title}</h1>
            <p>{copy.description}</p>
        </div>
        {copy.signIn && <a className={signInClass} href={copy.signIn.href}>{copy.signIn.label}</a>}
    </>;
}

function HydratedLandingHero({ copy, element }: { copy: LandingPage; element: HTMLElement }) {
    useEffect(() => {
        element.setAttribute('data-react-ready', '');
    }, [element]);

    return <LandingHero copy={copy} />;
}

function isText(value: unknown): value is string {
    return typeof value === 'string' && value.trim().length > 0;
}

function isRecord(value: unknown): value is Record<string, unknown> {
    return value !== null && typeof value === 'object' && !Array.isArray(value);
}

function readPage(script: Element | null, origin: string): LandingPage | undefined {
    if (!script?.matches('script[type="application/json"]')) return;
    try {
        const copy: unknown = JSON.parse(script.textContent ?? '');
        if (!isRecord(copy) || !isText(copy.label) || !isText(copy.title) || !isText(copy.description)) return;

        let signIn: LandingPage['signIn'] = null;
        if (copy.signIn !== null) {
            if (!isRecord(copy.signIn) || !isText(copy.signIn.href) || !isText(copy.signIn.label)) return;
            const url = new URL(copy.signIn.href, origin);
            if (url.origin !== origin || !['http:', 'https:'].includes(url.protocol)) return;
            signIn = { href: copy.signIn.href, label: copy.signIn.label };
        }

        return { label: copy.label, title: copy.title, description: copy.description, signIn };
    } catch {
        // Initial HTML remains the usable landing page.
    }
}

export function mountLandingIntro(element: HTMLElement) {
    const doc = element.ownerDocument;
    const copy = readPage(doc.getElementById('landing-hero-data'), doc.location.origin);
    if (!copy) return;

    const [intro, link] = element.children;
    const [label, title, description] = intro?.children ?? [];
    // Refuse hydration if handoff and native markup disagree. Never replace a live anchor on error.
    if (element.children.length !== (copy.signIn ? 2 : 1) || !intro?.matches('.public-hero__intro')
        || intro.children.length !== 3 || !label?.matches('span.public-hero__label')
        || !title?.matches('h1#landing-title') || !description?.matches('p')
        || label.textContent !== copy.label || title.textContent !== copy.title || description.textContent !== copy.description
        || (copy.signIn && (!link?.matches('a') || link.getAttribute('href') !== copy.signIn.href
            || link.className !== signInClass || link.textContent !== copy.signIn.label))) return;

    return hydrateRoot(element, <HydratedLandingHero copy={copy} element={element} />);
}
