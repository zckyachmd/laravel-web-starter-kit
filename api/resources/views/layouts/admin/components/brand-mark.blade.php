@props(['logo' => null, 'icon' => null])

<span class="app-shell-brand__mark" aria-hidden="true">
    <x-ui.icon :name="$icon ?: 'layers'" />
    @if (is_string($logo) && trim($logo) !== '')
        <img src="{{ asset($logo) }}" width="36" height="36" alt="" data-shell-brand-image hidden>
    @endif
</span>
