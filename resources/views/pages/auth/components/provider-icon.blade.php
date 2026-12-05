@props(['provider'])

@if ($provider === 'passkey')
    <svg class="auth-provider-icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="m12 11 7 7m-4-4 2-2m0 4 2-2" />
        <circle cx="8.5" cy="7.5" r="4.5" />
    </svg>
@elseif ($provider === 'google')
    <svg class="auth-provider-icon" viewBox="0 0 24 24" aria-hidden="true">
        <path fill="#4285F4" d="M21.6 12.2c0-.7-.1-1.3-.2-1.9H12v3.6h5.4a4.7 4.7 0 0 1-2 3.1v2.5h3.3c1.9-1.8 2.9-4.3 2.9-7.3Z"/>
        <path fill="#34A853" d="M12 22c2.7 0 5-1 6.7-2.5l-3.3-2.5c-.9.6-2.1 1-3.4 1-2.6 0-4.9-1.8-5.7-4.2H2.9v2.6A10 10 0 0 0 12 22Z"/>
        <path fill="#FBBC05" d="M6.3 13.8a6 6 0 0 1 0-3.6V7.6H2.9a10 10 0 0 0 0 8.8l3.4-2.6Z"/>
        <path fill="#EA4335" d="M12 6c1.5 0 2.8.5 3.9 1.5l2.9-2.9A9.8 9.8 0 0 0 12 2a10 10 0 0 0-9.1 5.6l3.4 2.6C7.1 7.8 9.4 6 12 6Z"/>
    </svg>
@elseif ($provider === 'apple')
    <svg class="auth-provider-icon" viewBox="0 0 24 24" aria-hidden="true" fill="currentColor">
        <path d="M17 12.3c0-2.1 1.7-3.1 1.8-3.2-1-1.5-2.6-1.7-3.1-1.7-1.4-.2-2.6.8-3.3.8-.7 0-1.8-.8-2.9-.8-1.5 0-2.9.9-3.7 2.3-1.6 2.8-.4 6.8 1.1 9 .7 1.1 1.6 2.2 2.7 2.2 1.1 0 1.5-.7 2.9-.7s1.8.7 2.9.7c1.2 0 2-1.1 2.7-2.1.9-1.2 1.3-2.3 1.3-2.4-.1 0-2.4-1-2.4-4.1ZM14.9 5.9c.6-.8 1-1.8.9-2.9-.9.1-2 .6-2.7 1.4-.6.7-1.1 1.7-1 2.7 1 .1 2.1-.5 2.8-1.2Z"/>
    </svg>
@endif
