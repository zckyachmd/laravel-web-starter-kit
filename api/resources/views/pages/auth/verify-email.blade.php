@php
    $copy = 'auth-screens.screens.verify-email';
    $reactIntro = config('app.auth_presentation_pilot') === true;
    $notice = trim(($status ?? '').' '.__('auth-screens.messages.'.$message));
    $page = [
        'notice' => $notice,
        'errors' => $errors->all(),
        'errorHeading' => __('auth-screens.messages.form_error'),
        'csrf' => csrf_token(),
        'resend' => ['path' => route('verification.send', absolute: false), 'label' => __($copy.'.action')],
        'logout' => ['path' => route('logout', absolute: false), 'label' => __('auth-screens.links.logout')],
    ];
@endphp
<x-layouts::auth :title="__($copy.'.title')" :description="__($copy.'.description')" context="security" :react-intro="$reactIntro">
    @vite('resources/js/pages/auth/verify-email.js')

    <div class="contents" data-auth-verify-email-fallback>
        @if ($errors->any())
            <x-ui.alert variant="danger">
                <p>{{ __('auth-screens.messages.form_error') }}</p>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        <x-ui.alert data-auth-verify-email-note>{{ $notice }}</x-ui.alert>

        <form class="auth-form" method="post" action="{{ $action }}">
            @csrf
            <x-ui.button type="submit" size="lg">{{ __($copy.'.action') }}</x-ui.button>
        </form>

        <form class="auth-footer" method="post" action="{{ $logoutAction }}">
            @csrf
            <x-ui.button variant="link" type="submit">{{ __('auth-screens.links.logout') }}</x-ui.button>
        </form>
    </div>
    <div class="contents" data-auth-verify-email-react hidden></div>
    <script type="application/json" id="verify-email-page-data">{!! \Illuminate\Support\Js::encode($page) !!}</script>
</x-layouts::auth>
