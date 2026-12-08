import { createRoot } from 'react-dom/client';
import { RouterProvider } from 'react-router';
import { createUsersRouter } from './router';

const root = document.getElementById('users-pilot');

if (root) {
    const router = createUsersRouter({
        locale: document.documentElement.lang === 'id' ? 'id' : 'en',
        timeZone: root.dataset.timeZone || 'UTC',
        apiBaseUrl: root.dataset.apiBaseUrl || undefined,
    });

    createRoot(root).render(<RouterProvider router={router} />);
}
