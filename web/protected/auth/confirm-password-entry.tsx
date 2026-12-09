import { mountConfirmPassword } from './confirm-password';

const target = document.querySelector<HTMLElement>('[data-auth-confirm-password-react]');
const fallback = document.querySelector<HTMLElement>('[data-auth-confirm-password-fallback]');
const data = document.querySelector<HTMLScriptElement>('script[type="application/json"]#confirm-password-page-data');

if (target && fallback && data) {
    mountConfirmPassword(target, fallback, data);
}
