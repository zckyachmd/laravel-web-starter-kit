type HelpCopy = {
    heading: string;
    cardHeading: string;
    description: string;
};

const pageCopy = {
    en: {
        heading: 'Help',
        cardHeading: 'Find your way around',
        description: 'Use the navigation to find available pages. On a keyboard, press Ctrl+K or Command+K to open page search, and Escape to close it.',
    },
    id: {
        heading: 'Bantuan',
        cardHeading: 'Cara menggunakan ruang kerja',
        description: 'Gunakan navigasi untuk menemukan halaman yang tersedia. Di keyboard, tekan Ctrl+K atau Command+K untuk membuka pencarian halaman, dan Escape untuk menutupnya.',
    },
} satisfies Record<'en' | 'id', HelpCopy>;

export function WorkspaceHelpPage({ locale }: { locale: keyof typeof pageCopy }) {
    const copy = pageCopy[locale];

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
