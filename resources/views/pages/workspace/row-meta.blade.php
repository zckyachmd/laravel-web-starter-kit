<td><x-ui.badge variant="default" class="app-shell-status"><span aria-hidden="true">{{ $row['status'] === 'active' ? '●' : '○' }}</span>{{ __('design-system.listings.'.$row['status']) }}</x-ui.badge></td>
<td class="app-shell-listing-meta">{{ __('workspace.visibility_'.$row['visibility']) }}</td>
<td class="app-shell-listing-meta">
    <span class="app-shell-table-owner">
        <span class="app-shell-table-owner__initials" aria-hidden="true">{{ $row['ownerInitials'] }}</span>
        <span>{{ $row['owner'] }}</span>
    </span>
</td>
<td class="hidden sm:table-cell"><time datetime="{{ $row['updated'] }}">{{ \Illuminate\Support\Carbon::parse($row['updated'])->translatedFormat('d M Y') }}</time></td>
