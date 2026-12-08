import { useLayoutEffect } from 'react';
import { createRoot } from 'react-dom/client';

export type DashboardCopy = {
    heading: string;
    description: string;
    emptyHeading: string;
    emptyDescription: string;
};

export function DashboardPilot({ copy, onReady }: { copy: DashboardCopy; onReady: () => void }) {
    useLayoutEffect(onReady, [onReady]);

    return (
        <>
            <div className="app-shell-page-heading workspace-dashboard-heading">
                <div className="grid gap-field">
                    <h1 className="ui-heading ui-heading--display">{copy.heading}</h1>
                    <p className="ui-text ui-text--base ui-text--muted">{copy.description}</p>
                </div>
            </div>
            <div className="ds-state ds-state--plain" data-state="empty">
                <div className="ds-state__icon" aria-hidden="true">
                    <svg className="ui-icon ui-icon--md" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                        <rect x="3" y="4" width="18" height="13" rx="2" />
                        <path d="M8 21h8m-4-4v4" />
                    </svg>
                </div>
                <div className="ds-state__copy">
                    <h2 className="ui-heading ui-heading--subsection">{copy.emptyHeading}</h2>
                    <p className="ui-text ui-text--base ui-text--muted">{copy.emptyDescription}</p>
                </div>
            </div>
        </>
    );
}

export function mountDashboardPilot(element: HTMLElement) {
    const fallback = element.previousElementSibling;
    const { heading, description, emptyHeading, emptyDescription } = element.dataset;

    if (fallback?.id !== 'dashboard-pilot-fallback' || !heading || !description || !emptyHeading || !emptyDescription) return;

    createRoot(element).render(<DashboardPilot copy={{ heading, description, emptyHeading, emptyDescription }} onReady={() => {
        // Avoid blank content if JS fails before the React tree commits.
        fallback.remove();
        element.classList.add('contents');
        element.hidden = false;
    }} />);
}
