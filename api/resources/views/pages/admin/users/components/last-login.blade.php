@if ($member->last_login_at)
    <time datetime="{{ $member->last_login_at->toIso8601String() }}">
        {{ $member->last_login_at->timezone($timeZone)->locale(app()->getLocale())->translatedFormat('j M Y, H:i') }}
    </time>
@else
    <x-ui.text size="sm" tone="muted">{{ __('admin-users.never') }}</x-ui.text>
@endif
