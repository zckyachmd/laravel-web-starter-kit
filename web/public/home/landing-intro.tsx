import { useEffect } from 'react';
import { hydrateRoot } from 'react-dom/client';

type LandingIntroCopy = {
    label: string;
    title: string;
    description: string;
};

function LandingIntro({ copy, element }: { copy: LandingIntroCopy; element: HTMLElement }) {
    useEffect(() => {
        element.setAttribute('data-react-ready', '');
    }, [element]);

    return <>
        <span className="public-hero__label"><span aria-hidden="true" />{copy.label}</span>
        <h1 id="landing-title">{copy.title}</h1>
        <p>{copy.description}</p>
    </>;
}

export function mountLandingIntro(element: HTMLElement) {
    const [labelElement, titleElement, descriptionElement] = element.children;
    if (element.children.length !== 3 || !labelElement?.matches('span.public-hero__label')
        || !titleElement?.matches('h1#landing-title') || !descriptionElement?.matches('p')) return;

    // Hydrate Laravel's localized HTML in place; the server remains the source of copy.
    const label = labelElement.textContent;
    const title = titleElement.textContent;
    const description = descriptionElement.textContent;
    if (!label?.trim() || !title?.trim() || !description?.trim()) return;

    return hydrateRoot(element, <LandingIntro copy={{ label, title, description }} element={element} />);
}
