import { mountPasskeySignIn } from './passkey-sign-in';

const target = document.querySelector<HTMLElement>('[data-auth-passkey-sign-in]');
const data = document.querySelector<HTMLScriptElement>('script[type="application/json"]#passkey-sign-in-data');

const navigation = document.querySelector<HTMLElement>('[data-auth-passkey-navigation]');
const fallback = document.querySelector<HTMLElement>('[data-auth-passkey-navigation-fallback]');

if (target && data && navigation && fallback) mountPasskeySignIn(target, data, navigation, fallback);
