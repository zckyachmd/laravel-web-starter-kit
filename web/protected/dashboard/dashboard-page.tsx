type DashboardCopy = {
    heading: string;
    description: string;
    emptyHeading: string;
    emptyDescription: string;
};

const pageCopy = {
    en: {
        heading: 'Dashboard',
        description: 'An overview of workspace activity and access.',
        emptyHeading: 'No workspace data yet',
        emptyDescription: 'Workspace activity will appear here when data is available.',
    },
    id: {
        heading: 'Dashboard',
        description: 'Ringkasan aktivitas dan akses workspace.',
        emptyHeading: 'Belum ada data ruang kerja',
        emptyDescription: 'Aktivitas ruang kerja akan tampil di sini saat datanya tersedia.',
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
                </div>
            </div>
        </>
    );
}
