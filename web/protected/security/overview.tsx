import { useLayoutEffect } from 'react';
import { mountPilotContent } from '../../shared/pilot-content';
import { Badge } from '../../shared/ui/badge';

type SecurityOverviewCopy = {
    title: string;
    headingId?: string;
    description: string;
};

function SecuritySummary({ copy, onReady }: { copy: SecurityOverviewCopy; onReady: () => void }) {
    useLayoutEffect(onReady, [onReady]);

    return (
        <div className="grid min-w-0 gap-field">
            <h2 id={copy.headingId} className="ui-heading ui-heading--subsection">{copy.title}</h2>
            <p className="ui-text ui-text--sm ui-text--muted">{copy.description}</p>
        </div>
    );
}

function EnrolledStatus({ label, onReady }: { label: string; onReady: () => void }) {
    useLayoutEffect(onReady, [onReady]);

    return <Badge variant="success">{label}</Badge>;
}

export function mountSecurityOverview(element: HTMLElement) {
    const fallback = element.previousElementSibling;
    const copyId = element.dataset.securityOverviewCopy;
    const statusId = element.dataset.securityOverviewStatus;

    if (copyId && fallback?.id === copyId) {
        const heading = fallback.querySelector('h2');
        const title = heading?.textContent?.trim();
        const description = fallback.querySelector('p')?.textContent?.trim();
        if (!title || !description) return;

        mountPilotContent(element, copyId, (onReady) => (
            <SecuritySummary copy={{ title, description, headingId: heading?.id || undefined }} onReady={onReady} />
        ));
    } else if (statusId && fallback?.id === statusId) {
        const label = fallback.textContent?.trim();
        if (!label) return;

        mountPilotContent(element, statusId, (onReady) => <EnrolledStatus label={label} onReady={onReady} />);
    }
}
