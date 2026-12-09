import { WorkspaceLink } from '../layout/workspace-link';
import { buttonVariants } from '../../shared/ui/button';

type DashboardCopy = {
    heading: string;
    description: string;
    emptyHeading: string;
    emptyDescription: string;
    emptyHelp: string;
};

const pageCopy = {
    en: {
        heading: 'Dashboard',
        description: 'An overview of workspace activity and access.',
        emptyHeading: 'No activity to display',
        emptyDescription: 'The workspace guide covers navigation and keyboard shortcuts.',
        emptyHelp: 'Open workspace guide',
    },
    id: {
        heading: 'Dashboard',
        description: 'Ringkasan aktivitas dan akses workspace.',
        emptyHeading: 'Belum ada aktivitas untuk ditampilkan',
        emptyDescription: 'Panduan menjelaskan menu dan pintasan keyboard yang tersedia.',
        emptyHelp: 'Buka panduan ruang kerja',
    },
} satisfies Record<'en' | 'id', DashboardCopy>;

export function DashboardPage({ locale }: { locale: keyof typeof pageCopy }) {
    const copy = pageCopy[locale];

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
                    <WorkspaceLink className={buttonVariants('outline', 'ui-button--lg justify-self-start')} href="/dashboard/help">
                        <svg className="ui-icon ui-icon--md ui-button__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path d="M12 6C9 4 6 4 3 5v14c3-1 6-1 9 1 3-2 6-2 9-1V5c-3-1-6-1-9 1Zm0 0v14" />
                        </svg>
                        {copy.emptyHelp}
                    </WorkspaceLink>
                </div>
            </div>
        </>
    );
}
