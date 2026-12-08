import { createRoot } from 'react-dom/client';
import { ProfilePage } from './profile-page';

const root = document.getElementById('profile-app');
if (root) {
    createRoot(root).render(<ProfilePage language={document.documentElement.lang.startsWith('id') ? 'id' : 'en'} />);
}
