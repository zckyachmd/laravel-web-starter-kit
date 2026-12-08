import { useLayoutEffect } from 'react';
import { mountPilotContent } from '../../shared/pilot-content';

type HelpCopy = {
    heading: string;
    cardHeading: string;
    description: string;
};

export function WorkspaceHelpPilot({ copy, onReady }: { copy: HelpCopy; onReady: () => void }) {
    useLayoutEffect(onReady, [onReady]);

    return (
        <>
            <div className="app-shell-page-heading">
                <h1 className="ui-heading ui-heading--display">{copy.heading}</h1>
            </div>
            <section className="ds-card">
                <header className="ds-card__heading">
                    <h2 className="ui-heading ui-heading--subsection">{copy.cardHeading}</h2>
                </header>
                <div className="grid gap-field">
                    <p className="ui-text ui-text--base ui-text--default">{copy.description}</p>
                </div>
            </section>
        </>
    );
}

export function mountWorkspaceHelpPilot(element: HTMLElement) {
    const { heading, cardHeading, description } = element.dataset;
    if (!heading || !cardHeading || !description) return;

    mountPilotContent(element, 'workspace-help-fallback', (onReady) => (
        <WorkspaceHelpPilot copy={{ heading, cardHeading, description }} onReady={onReady} />
    ));
}
