import { useState } from 'react';
import { createRoot } from 'react-dom/client';
import { ProtectedLayout } from '../layout/protected-layout';
import { ProfilePage } from './profile-page';

const root = document.getElementById('profile-app');
function ProfileApp({ root }: { root: HTMLElement }) {
    const language = document.documentElement.lang.startsWith('id') ? 'id' : 'en';
    const { brand, shellUrl, version } = root.dataset;
    const [editing, setEditing] = useState(false);
    const [shellRevision, setShellRevision] = useState(0);
    const title = language === 'id'
        ? editing ? 'Edit profil' : 'Pengaturan akun'
        : editing ? 'Edit profile' : 'Account settings';

    return (
        <ProtectedLayout language={language} title={title} brand={brand} shellUrl={shellUrl ?? ''}
            version={version} revision={shellRevision}>
            <ProfilePage language={language} onEditingChange={setEditing}
                onProfileChanged={() => setShellRevision((revision) => revision + 1)} />
        </ProtectedLayout>
    );
}

if (root) createRoot(root).render(<ProfileApp root={root} />);
