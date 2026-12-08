@props(['commands', 'appearance'])

<dialog id="workspace-command" closedby="any" class="app-shell-dialog app-shell-command" aria-labelledby="workspace-command-title">
    <h2 class="sr-only" id="workspace-command-title">{{ __('ui.shell.search') }}</h2>
    <div class="app-shell-command__header">
        <x-ui.label class="sr-only" for="workspace-command-search">{{ __('ui.shell.search_label') }}</x-ui.label>
        <div class="ds-search-control app-shell-command__field">
            <x-ui.icon name="search" size="lg" />
            <x-ui.input id="workspace-command-search" type="search" maxlength="100" autocomplete="off"
                :placeholder="__('ui.shell.search').'…'" aria-controls="workspace-command-results" data-shell-search autofocus />
        </div>
        <form method="dialog">
            <button type="submit" class="app-shell-command__close" aria-label="{{ __('ui.shell.close') }}">
                <x-ui.icon name="x" />
            </button>
        </form>
    </div>
    <div id="workspace-command-results" class="app-shell-command__body" role="region" aria-label="{{ __('ui.shell.search_results') }}">
        @foreach ($commands as $group => $entries)
            <div data-shell-command-group>
                <h3>{{ $group }}</h3>
                <ul>
                    @foreach ($entries as $entry)
                        <li>
                            <a href="{{ $entry['url'] }}" class="app-shell-command__result" data-shell-command-item
                                @if ($entry['queryOnly'] ?? false) data-shell-command-query-only @endif>
                                <x-ui.icon :name="$entry['icon']" />
                                <span data-shell-command-label>{{ $entry['label'] }}</span>
                                <small aria-hidden="true">{{ $entry['meta'] }}</small>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
        @if ($appearance)
            <div data-shell-command-group>
                <h3>{{ __('ui.shell.command_preferences') }}</h3>
                <ul><li>
                    <button type="button" class="app-shell-command__result" data-shell-command-item data-shell-appearance aria-pressed="false" hidden>
                        <x-ui.icon name="sun" class="app-shell-theme-light" />
                        <x-ui.icon name="moon" class="app-shell-theme-dark" />
                        <span data-shell-command-label>{{ __('ui.shell.command_theme') }}</span>
                        <small aria-hidden="true">{{ __('ui.light') }} / {{ __('ui.dark') }}</small>
                    </button>
                </li></ul>
            </div>
        @endif
        <p data-shell-empty role="status" hidden>{{ __('ui.shell.no_results') }}</p>
    </div>
    <footer class="app-shell-command__footer">
        <div class="app-shell-command__hints">
            <span><x-ui.kbd :keys="['up']" /><x-ui.kbd :keys="['down']" /> {{ __('ui.shell.command_select') }}</span>
            <span><x-ui.kbd :keys="['enter']" /> {{ __('ui.shell.command_open') }}</span>
            <span><x-ui.kbd :keys="['escape']" /> {{ __('ui.shell.close') }}</span>
        </div>
        <span>{{ __('ui.shell.command_scope') }}</span>
    </footer>
</dialog>
