import { mountPasskeySignIn } from './passkey-sign-in';

const target = document.querySelector<HTMLElement>('[data-auth-passkey-sign-in]');
const data = document.querySelector<HTMLScriptElement>('script[type="application/json"]#passkey-sign-in-data');

if (target && data) mountPasskeySignIn(target, data);
