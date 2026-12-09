<style id="workspace-boot-unavailable-styles">
    html[data-theme="dark"] { color-scheme: dark; }
    html[data-theme="light"] { color-scheme: light; }
    html[data-theme="system"] { color-scheme: light dark; }
    body {
        /* The standalone error document's neutral surfaces, without any build assets. */
        --boot-canvas: light-dark(#f8f7f2, #111111);
        --boot-surface: light-dark(#fffef9, #252523);
        --boot-text: light-dark(#232323, #f5f5ef);
        --boot-muted: light-dark(#555550, #bcbcb4);
        --boot-line: light-dark(#deded6, transparent);
        margin: 0;
        background: var(--boot-canvas);
        color: var(--boot-text);
        font: 0.9375rem/1.5 system-ui, sans-serif;
    }
    .workspace-boot {
        display: grid;
        align-content: safe center;
        justify-items: center;
        box-sizing: border-box;
        min-block-size: 100vh;
        min-block-size: 100svh;
        padding: 1.5rem 1rem;
    }
    .workspace-boot__panel {
        display: grid;
        justify-items: center;
        gap: 1rem;
        box-sizing: border-box;
        inline-size: min(100%, 26rem);
        padding: 1rem;
        border: 1px solid var(--boot-line);
        border-radius: 1.25rem;
        background: var(--boot-surface);
        overflow-wrap: anywhere;
        text-align: center;
    }
    #workspace-boot-title { margin: 0; font-size: 1.5rem; font-weight: 600; line-height: 1.25; }
    .workspace-boot p { margin: .375rem 0 0; color: var(--boot-muted); }
    .workspace-boot .ds-state__copy { max-inline-size: 37ch; }
    .workspace-boot .ds-state__actions { display: flex; flex-wrap: wrap; justify-content: center; gap: .5rem; }
    .workspace-boot .ui-button {
        display: inline-grid;
        place-items: center;
        box-sizing: border-box;
        min-block-size: 2.75rem;
        padding: .5rem .875rem;
        border-radius: .75rem;
        color: var(--boot-text);
        font-size: .875rem;
        font-weight: 600;
        text-decoration: none;
    }
    .workspace-boot .ui-button--primary { background: var(--boot-text); color: var(--boot-surface); }
    .workspace-boot .ui-button:hover { text-decoration: underline; text-underline-offset: .2em; }
    .workspace-boot .ui-button:focus-visible { outline: 2px solid var(--boot-text); outline-offset: 2px; }
    @media (min-width: 40rem) {
        .workspace-boot { padding: 2rem; }
        .workspace-boot__panel { padding: 1.5rem; gap: 1.5rem; }
        #workspace-boot-title { font-size: 1.625rem; }
    }
    @media (forced-colors: active) {
        .workspace-boot .ui-button--primary { border: 1px solid ButtonText; }
        .workspace-boot .ui-button:focus-visible { outline-color: Highlight; }
    }
</style>
