export function init() {
    const platform = navigator.userAgentData?.platform || navigator.platform;
    if (!/^(Mac|iPhone|iPad|iPod)/i.test(platform)) return;

    for (const key of document.querySelectorAll('[data-ui-kbd-native]')) {
        key.textContent = key.dataset.uiKbdNative;
    }
}
