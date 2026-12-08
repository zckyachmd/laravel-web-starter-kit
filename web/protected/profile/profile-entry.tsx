import { createRoot } from 'react-dom/client';
import { ProtectedLayout } from '../layout/protected-layout';
import { ProfilePage } from './profile-page';

const root = document.getElementById('profile-app');
if (root) {
    const language = document.documentElement.lang.startsWith('id') ? 'id' : 'en';
    const { brand, shellUrl, version } = root.dataset;

    createRoot(root).render(
        <ProtectedLayout language={language} title={language === 'id' ? 'Pengaturan akun' : 'Account settings'}
            brand={brand} shellUrl={shellUrl ?? ''} version={version}>
            <ProfilePage language={language} />
        </ProtectedLayout>,
    );
}
