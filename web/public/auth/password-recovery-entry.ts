import { mountRecoveryBody, mountRecoveryControls } from './password-recovery';

const target = document.querySelector<HTMLElement>('[data-password-recovery-controls]');
const fallback = document.querySelector<HTMLElement>('[data-password-recovery-fallback]');
const data = document.querySelector<HTMLScriptElement>('script[type="application/json"]#password-recovery-data');

const body = document.querySelector<HTMLElement>('[data-password-recovery-body]');
const bodyFallback = document.querySelector<HTMLElement>('[data-password-recovery-feedback-fallback]');
const navigation = document.querySelector<HTMLElement>('[data-password-recovery-navigation]');
const navigationFallback = document.querySelector<HTMLElement>('[data-password-recovery-navigation-fallback]');

if (body && bodyFallback && navigation && navigationFallback && data) {
    mountRecoveryBody(body, bodyFallback, navigation, navigationFallback, data);
}
if (target && fallback && data) {
    mountRecoveryControls(target, fallback, data);
}
