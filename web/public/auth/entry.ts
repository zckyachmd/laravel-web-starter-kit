import { mountAuthEntry } from './entry-form';

const target = document.querySelector<HTMLElement>('[data-auth-entry]');
const fallback = document.querySelector<HTMLElement>('[data-auth-entry-fallback]');
const data = document.querySelector<HTMLScriptElement>('script[type="application/json"]#auth-entry-data');

if (target && fallback && data) {
    mountAuthEntry(target, fallback, data);
}
