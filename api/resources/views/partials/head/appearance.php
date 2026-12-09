<script>
    (() => {
        const root = document.documentElement;
        try {
            if (root.hasAttribute('data-account-theme')) {
                if (['system', 'light', 'dark'].includes(root.dataset.theme)) {
                    localStorage.setItem('starter-kit:appearance', root.dataset.theme);
                }
                root.toggleAttribute('data-shell-collapsed', localStorage.getItem('starter-kit:sidebar') === 'collapsed');
            }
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
        // Let standalone, script-free error pages read only the appearance preference.
        if (root.dataset.appearanceOptions?.split(' ').includes(root.dataset.theme)) {
            document.cookie = `starter_kit_appearance=${root.dataset.theme}; Path=/; Max-Age=31536000; SameSite=Lax${location.protocol === 'https:' ? '; Secure' : ''}`;
        }
    })();
</script>
