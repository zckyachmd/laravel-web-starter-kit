import { init as initNotifications } from './notification-preview.js';

initNotifications();

const form = document.querySelector('[data-preview-sign-out]');
const status = document.querySelector('.app-shell-preview-sign-out');
if (form && status) {
    let timer;
    form.addEventListener('submit', () => {
        status.hidden = false;
        clearTimeout(timer);
        timer = setTimeout(() => { status.hidden = true; }, 6000);
    });
}
