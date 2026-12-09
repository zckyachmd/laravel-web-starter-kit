import { mountChallengeControls } from './login-challenge';

const target = document.querySelector<HTMLElement>('[data-auth-challenge-controls]');
const fallback = document.querySelector<HTMLElement>('[data-auth-challenge-fallback]');
const data = document.querySelector<HTMLScriptElement>('script[type="application/json"]#auth-challenge-data');

if (target && fallback && data) {
    mountChallengeControls(target, fallback, data);
}
