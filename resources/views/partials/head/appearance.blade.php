<script>
    (() => {
        const root = document.documentElement;
        try {
            for (const [name, attribute] of Object.entries({
                appearance: 'theme',
                density: 'density',
                accent: 'accent',
                palette: 'palette',
                clock: 'clock',
            })) {
                if (name === 'appearance' && root.hasAttribute('data-account-theme')) continue;
                const allowed = root.dataset[`${name}Options`]?.split(' ');
                const value = localStorage.getItem(`starter-kit:${name}`);
                if (allowed?.includes(value)) root.dataset[attribute] = value;
            }
        } catch {
            // Platform defaults remain valid if browser storage is disabled.
        }
    })();
</script>
