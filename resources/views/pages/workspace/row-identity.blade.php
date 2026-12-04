<span class="app-shell-row-identity">
    <span class="app-shell-row-folder"><x-ui.icon name="folder" size="sm" /></span>
    <span class="min-w-0">
        <span>{{ $row['name'] }}</span>
        <span class="app-shell-listing-summary">{{ __('workspace.category_'.$row['category']) }}</span>
        <time class="block text-muted-foreground sm:hidden" datetime="{{ $row['updated'] }}">{{ \Illuminate\Support\Carbon::parse($row['updated'])->translatedFormat('d M Y') }}</time>
    </span>
</span>
