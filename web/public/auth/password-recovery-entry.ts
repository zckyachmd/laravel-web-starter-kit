import { mountRecoveryControls } from './password-recovery';

const target = document.querySelector<HTMLElement>('[data-password-recovery-controls]');
const fallback = document.querySelector<HTMLElement>('[data-password-recovery-fallback]');
const data = document.querySelector<HTMLScriptElement>('script[type="application/json"]#password-recovery-data');

if (target && fallback && data) {
    mountRecoveryControls(target, fallback, data);
}
