<span class="workspace-row-identity">
    <span class="workspace-row-folder"><x-ui.icon name="folder" size="sm" /></span>
    <span class="min-w-0">
        <span>{{ $row['name'] }}</span>
        <span class="workspace-listing-summary">{{ __('workspace-preview.directory.category_'.$row['category']) }}</span>
        <time class="block text-muted-foreground sm:hidden" datetime="{{ $row['updated'] }}">{{ \Illuminate\Support\Carbon::parse($row['updated'])->translatedFormat('d M Y') }}</time>
    </span>
</span>
