@props(['brandLogo', 'brandIcon', 'brandLabel', 'brandDescription', 'navigation', 'hasUtilities', 'contextSwitcher' => null])

<dialog id="workspace-navigation" class="app-shell-dialog app-shell-drawer" aria-labelledby="workspace-navigation-title">
    <div class="app-shell-drawer__heading">
        <x-layouts::admin.components.brand-mark :logo="$brandLogo" :icon="$brandIcon" />
        <span class="app-shell-brand__name">
            <strong>{{ $brandLabel }}</strong>
            @if ($brandDescription)
                <small>{{ $brandDescription }}</small>
            @endif
        </span>
        <span class="sr-only" id="workspace-navigation-title">{{ __('ui.shell.navigation') }}</span>
        <form method="dialog"><x-ui.button type="submit" icon="x" variant="ghost" :label="__('ui.shell.close')" autofocus /></form>
    </div>
    <div class="app-shell-drawer__body">
        <x-layouts::admin.components.navigation :groups="$navigation" />
    </div>
    @if ($hasUtilities)
        <div class="app-shell-drawer__utilities" data-shell-utilities-mobile></div>
    @endif
    @if ($contextSwitcher)
        <div class="app-shell-drawer__context">
            <x-layouts::admin.components.context-switcher :context="$contextSwitcher" />
        </div>
    @endif
</dialog>
