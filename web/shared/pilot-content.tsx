import type { ReactNode } from 'react';
import { createRoot } from 'react-dom/client';

export function mountPilotContent(
    element: HTMLElement,
    fallbackId: string,
    render: (onReady: () => void) => ReactNode,
) {
    const fallback = element.previousElementSibling;
    if (fallback?.id !== fallbackId) return;

    createRoot(element).render(render(() => {
        // Keep the server-rendered content usable until React has committed.
        fallback.remove();
        element.classList.add('contents');
        element.hidden = false;
    }));
}
