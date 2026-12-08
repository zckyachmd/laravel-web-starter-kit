import { useLayoutEffect } from 'react';
import { mountPilotContent } from '../../shared/pilot-content';

type LandingIntroCopy = {
    label: string;
    title: string;
    description: string;
};

export function LandingIntro({ copy, onReady }: { copy: LandingIntroCopy; onReady: () => void }) {
    useLayoutEffect(onReady, [onReady]);

    return (
        <div className="public-hero__intro">
            <span className="public-hero__label"><span aria-hidden="true" />{copy.label}</span>
            <h1 id="landing-title">{copy.title}</h1>
            <p>{copy.description}</p>
        </div>
    );
}

export function mountLandingIntro(element: HTMLElement) {
    const fallback = element.previousElementSibling;
    if (fallback?.id !== 'landing-intro-fallback') return;

    const label = fallback.querySelector(':scope > .public-hero__label')?.textContent;
    const title = fallback.querySelector(':scope > h1#landing-title')?.textContent;
    const description = fallback.querySelector(':scope > p')?.textContent;

    if (!label?.trim() || !title?.trim() || !description?.trim()) return;

    // Read the localized copy from the real HTML, not a second serialized translation.
    mountPilotContent(element, 'landing-intro-fallback', (onReady) => (
        <LandingIntro copy={{ label, title, description }} onReady={onReady} />
    ));
}
