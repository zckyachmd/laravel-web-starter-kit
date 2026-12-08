import { createRoot } from 'react-dom/client';
import { createBrowserRouter, RouterProvider } from 'react-router';
import { ReactToaster } from '../../shared/ui/sonner';
import { createUsersRoutes } from './users-routes';

const root = document.getElementById('users-preview');
if (root) {
    const router = createBrowserRouter(createUsersRoutes({ locale: 'en', timeZone: 'UTC' }));
    createRoot(root).render(
        <>
            <RouterProvider router={router} />
            <ReactToaster label="Notifications" closeLabel="Close notification" />
        </>,
    );
}
