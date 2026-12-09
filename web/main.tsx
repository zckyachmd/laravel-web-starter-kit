const preferencesTheme = document.querySelector<HTMLElement>('[data-preferences-theme-pilot]');

if (preferencesTheme) {
    void import('./protected/preferences/theme-options')
        .then(({ mountThemeOptions }) => mountThemeOptions(preferencesTheme))
        .catch(() => { /* Keep the native theme options if React cannot load. */ });
}

const profile = document.getElementById('profile-facts-pilot');

if (profile) {
    void import('./protected/profile/profile-facts')
        .then(({ mountProfileFacts }) => mountProfileFacts(profile))
        .catch(() => { /* Keep the server-rendered profile facts visible. */ });
}

const profileEditFields = document.querySelectorAll<HTMLElement>('[data-profile-edit-field]');

if (profileEditFields.length) {
    void import('./protected/profile/profile-edit-fields')
        .then(({ mountProfileEditField }) => profileEditFields.forEach(mountProfileEditField))
        .catch(() => { /* Keep the native edit fields if the React module cannot load. */ });
}

const landingIntro = document.querySelector<HTMLElement>('[data-react-landing-intro]');

if (landingIntro) {
    void import('./public/home/landing-intro')
        .then(({ mountLandingIntro }) => mountLandingIntro(landingIntro))
        .catch(() => { /* Keep the server-rendered landing intro visible. */ });
}

const deviceSessionsList = document.getElementById('device-sessions-list-pilot');

if (deviceSessionsList) {
    void import('./protected/security/device-sessions-list')
        .then(({ mountDeviceSessionsList }) => mountDeviceSessionsList(deviceSessionsList))
        .catch(() => { /* Keep the Blade list and its native navigation usable. */ });
}

const passwordSections = document.querySelectorAll<HTMLElement>('[data-account-password-pilot]');

if (passwordSections.length) {
    void import('./protected/security/password-pilot')
        .then(({ mountPasswordSection }) => passwordSections.forEach(mountPasswordSection))
        .catch(() => { /* Keep the native password form available if the React module cannot load. */ });
}

const details = document.querySelectorAll<HTMLElement>('[data-security-overview-copy], [data-security-overview-status]');

if (details.length) {
    void import('./protected/security/overview')
        .then(({ mountSecurityOverview }) => details.forEach(mountSecurityOverview))
        .catch(() => { /* Keep the server-rendered security summaries available. */ });
}

const authIntro = document.querySelectorAll<HTMLElement>('[data-auth-intro]');

if (authIntro.length) {
    void import('./shared/auth/intro')
        .then(({ hydrateAuthIntro }) => authIntro.forEach(hydrateAuthIntro))
        .catch(() => { /* Server-rendered copy remains readable if the module cannot load. */ });
}

const authFields = document.querySelectorAll<HTMLElement>('[data-auth-text-field]');

if (authFields.length) {
    void import('./shared/auth/text-field')
        .then(({ mountAuthTextField }) => authFields.forEach(mountAuthTextField))
        .catch(() => { /* The native identity inputs remain available. */ });
}

const authSubmit = document.querySelector<HTMLElement>('[data-auth-submit]');

if (authSubmit) {
    void import('./shared/auth/submit')
        .then(({ mountAuthSubmit }) => mountAuthSubmit(authSubmit))
        .catch(() => { /* Keep the native submit button. */ });
}

const verifyEmail = document.querySelector<HTMLElement>('[data-auth-verify-email-react]');

if (verifyEmail) {
    void import('./protected/auth/verify-email')
        .then(({ mountVerifyEmail }) => mountVerifyEmail(verifyEmail))
        .catch(() => { /* The server-rendered notice, resend and logout remain usable. */ });
}

const recoveryControls = document.querySelector<HTMLElement>('[data-password-recovery-controls]');
const recoveryFeedback = document.querySelectorAll<HTMLElement>('[data-password-recovery-feedback]');
const recoveryNavigation = document.querySelector<HTMLElement>('[data-password-recovery-navigation]');

if (recoveryControls || recoveryFeedback.length || recoveryNavigation) {
    void import('./public/auth/password-recovery')
        .then(({ mountRecoveryControls, hydrateRecoveryFeedback, hydrateRecoveryNavigation }) => {
            if (recoveryControls) mountRecoveryControls(recoveryControls);
            recoveryFeedback.forEach(hydrateRecoveryFeedback);
            if (recoveryNavigation) hydrateRecoveryNavigation(recoveryNavigation);
        })
        .catch(() => { /* The native Fortify screen remains available. */ });
}

const authEntry = document.querySelector<HTMLElement>('[data-auth-entry]');

if (authEntry) {
    void import('./public/auth/entry-form')
        .then(({ mountAuthEntry }) => mountAuthEntry(authEntry))
        .catch(() => { /* Native sign-in and registration remain available. */ });
}

const confirmPassword = document.querySelector<HTMLElement>('[data-auth-confirm-password-react]');

if (confirmPassword) {
    void import('./protected/auth/confirm-password')
        .then(({ mountConfirmPassword }) => mountConfirmPassword(confirmPassword))
        .catch(() => { /* The native identity confirmation form remains available. */ });
}

const challengeControls = document.querySelector<HTMLElement>('[data-auth-challenge-controls]');
const challengeNavigation = document.querySelector<HTMLElement>('[data-auth-challenge-navigation]');

if (challengeControls || challengeNavigation) {
    void import('./public/auth/login-challenge')
        .then(({ mountChallengeControls, hydrateChallengeNavigation }) => {
            if (challengeControls) mountChallengeControls(challengeControls);
            if (challengeNavigation) hydrateChallengeNavigation(challengeNavigation);
        })
        .catch(() => { /* Keep the native challenge and its cancel form usable. */ });
}

const passkeySignIn = document.querySelector<HTMLElement>('[data-auth-passkey-sign-in]');

if (passkeySignIn) {
    void import('./public/auth/passkey-sign-in')
        .then(({ mountPasskeySignIn }) => mountPasskeySignIn(passkeySignIn))
        .catch(() => { /* Keep the native passkey form and password link. */ });
}
