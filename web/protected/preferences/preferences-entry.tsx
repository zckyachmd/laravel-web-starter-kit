import { createRoot } from 'react-dom/client';
import { ProtectedLayout } from '../layout/protected-layout';
import { PreferencesPage } from './preferences-page';
import { ReactToaster } from '../../shared/ui/sonner';

const root = document.getElementById('preferences-app');
if (root) {
    const language = document.documentElement.lang.startsWith('id') ? 'id' : 'en';
    createRoot(root).render(<ProtectedLayout language={language} title={language === 'id' ? 'Pengaturan akun' : 'Account settings'} brand={root.dataset.brand} shellUrl={root.dataset.shellUrl ?? ''} version={root.dataset.version}>
        {(shell) => <>
        <PreferencesPage language={language} showSecurity={shell?.account.links.some((link) => link.url === '/account/security')} />
        <ReactToaster label={language === 'id' ? 'Notifikasi' : 'Notifications'} closeLabel={language === 'id' ? 'Tutup' : 'Close'} />
        </>}
    </ProtectedLayout>);
}
