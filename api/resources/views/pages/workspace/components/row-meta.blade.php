<td><x-ui.badge variant="default" class="workspace-status"><span aria-hidden="true">{{ $row['status'] === 'active' ? '●' : '○' }}</span>{{ __('workspace-preview.listings.'.$row['status']) }}</x-ui.badge></td>
<td class="workspace-listing-meta">{{ __('workspace-preview.directory.visibility_'.$row['visibility']) }}</td>
<td class="workspace-listing-meta">
    <span class="workspace-table-owner">
        <span class="workspace-table-owner__initials" aria-hidden="true">{{ $row['ownerInitials'] }}</span>
        <span>{{ $row['owner'] }}</span>
    </span>
</td>
<td class="hidden sm:table-cell"><time datetime="{{ $row['updated'] }}">{{ \Illuminate\Support\Carbon::parse($row['updated'])->translatedFormat('d M Y') }}</time></td>
