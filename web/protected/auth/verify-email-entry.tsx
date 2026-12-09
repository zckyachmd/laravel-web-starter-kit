import { mountVerifyEmail } from './verify-email';

const target = document.querySelector<HTMLElement>('[data-auth-verify-email-react]');
const fallback = document.querySelector<HTMLElement>('[data-auth-verify-email-fallback]');
const data = document.querySelector<HTMLScriptElement>('script[type="application/json"]#verify-email-page-data');

if (target && fallback && data) {
    mountVerifyEmail(target, fallback, data);
}
