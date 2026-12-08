import { useEffect } from 'react';
import { hydrateRoot } from 'react-dom/client';

function IntroText({ copy, onReady }: { copy: string; onReady: () => void }) {
    useEffect(onReady, [onReady]);

    return copy;
}

export function hydrateAuthIntro(element: HTMLElement) {
    if (!element.matches('h1[data-auth-intro], p[data-auth-intro]')) return;
    if (element.childNodes.length !== 1 || element.firstChild?.nodeType !== Node.TEXT_NODE) return;

    const copy = element.textContent;
    if (!copy?.trim() || element.hasAttribute('data-auth-intro-ready')) return;

    hydrateRoot(element, <IntroText copy={copy} onReady={() => {
        element.setAttribute('data-auth-intro-ready', '');
    }} />);
}
