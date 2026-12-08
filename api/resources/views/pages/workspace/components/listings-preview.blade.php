@php
    $listingRoute ??= 'dev.design-system';
    $listingActionRoute ??= 'dev.design-system.listing-action';
    $isWorkspaceListing = $listingRoute === 'dev.workspace.listings';
    $listingUrl = fn (array $overrides = []) => route($listingRoute, array_replace($query, $overrides));
    $clearUrl = $listingUrl(['q' => null, 'status' => null, 'visibility' => null, 'name_filter' => null, 'updated_filter' => null, 'view' => null, 'from' => null, 'to' => null, 'page' => null]).'#listing-preview';
    $listingFormUrl = route($listingRoute).'#listing-preview';
    $actionUrl = route($listingActionRoute, $query);
    $modeUrl = fn (string $name, int $row) => $listingUrl(['mode' => $name, 'row' => $row]).($name === 'confirm' ? '#listing-confirm' : ($name === 'detail' ? '#listing-row-'.$row : '#listing-preview'));
    $sortUrl = fn (string $column, ?string $direction = null) => route($listingRoute, array_replace(array_diff_key($query, ['page' => true]), [
        'sort' => $column, 'dir' => $direction ?? ($filters['sort'] === $column && $filters['dir'] === 'asc' ? 'desc' : 'asc'),
    ])).'#listing-preview';
    $returnUrl = $listingUrl().($selected ? '#listing-menu-'.$selected['id'] : '#listing-preview');
    $sortState = fn (string $column) => $filters['sort'] !== $column ? 'none' : ($filters['dir'] === 'asc' ? 'ascending' : 'descending');
@endphp
<section id="listing-preview" data-listing-preview class="grid min-w-0 gap-group">
    @if (($mode === 'edit' && $selected) || $mode === 'create')
        <div class="grid gap-field">
            <x-ui.button :href="$returnUrl" variant="back">{{ __('workspace-preview.listings.back') }}</x-ui.button>
            <x-ui.heading level="2" size="title">{{ __($mode === 'create' ? 'workspace-preview.directory.new_workspace' : 'workspace-preview.listings.edit_heading') }}</x-ui.heading>
            <x-ui.text tone="muted">{{ __('workspace-preview.listings.session_only') }}</x-ui.text>
        </div>
        @if ($errors->any())
            <x-ui.alert variant="danger" id="listing-error-summary" role="alert">
                <p>{{ __('workspace-preview.listings.fix_errors') }}</p>
                <ul class="list-disc ps-5">
                    @foreach ($errors->messages() as $field => $messages)
                        <li>
                            @if (in_array($field, ['name', 'description'], true))
                                <a class="ds-text-link" href="#edit-{{ $field }}">{{ $messages[0] }}</a>
                            @else
                                {{ $messages[0] }}
                            @endif
                        </li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif
        <x-composite.card>
            <form class="ds-edit-form" method="post" action="{{ $actionUrl }}" data-listing-form>
                @csrf
                <input type="hidden" name="intent" value="{{ $mode === 'create' ? 'create' : 'save' }}">
                @if ($mode === 'edit')<input type="hidden" name="id" value="{{ $selected['id'] }}">@endif
                <div class="grid gap-field">
                    <x-ui.label for="edit-name" required>{{ __('workspace-preview.listings.name') }}</x-ui.label>
                    <x-ui.input id="edit-name" name="name" maxlength="80" :value="old('name', $selected['name'] ?? '')" :error="$errors->first('name')" required />
                    @error('name')<x-ui.field-error for="edit-name">{{ $message }}</x-ui.field-error>@enderror
                </div>
                <div class="grid gap-field">
                    <x-ui.label for="edit-description">{{ __('workspace-preview.listings.description') }}</x-ui.label>
                    <x-ui.textarea id="edit-description" name="description" maxlength="240" :error="$errors->first('description')">{{ old('description', $selected['description'] ?? '') }}</x-ui.textarea>
                    @error('description')<x-ui.field-error for="edit-description">{{ $message }}</x-ui.field-error>@enderror
                </div>
                <div class="ds-actions">
                    <a class="ds-action-link" href="{{ $returnUrl }}">{{ __('workspace-preview.listings.cancel') }}</a>
                    <x-ui.button type="submit">{{ __('workspace-preview.listings.save') }}</x-ui.button>
                </div>
                <p data-listing-pending hidden role="status">{{ __('workspace-preview.listings.pending') }}</p>
            </form>
        </x-composite.card>
    @else
        @unless ($isWorkspaceListing)
            <div class="grid gap-field">
                <x-ui.heading level="2" size="title">{{ __('workspace-preview.listings.heading') }}</x-ui.heading>
                <x-ui.text tone="muted" class="max-w-reading">{{ __('workspace-preview.listings.intro') }}</x-ui.text>
            </div>
        @endunless

        @if ($errors->any())
            <x-ui.alert variant="danger" role="alert">{{ __('workspace-preview.listings.invalid_request') }} {{ $errors->first() }}</x-ui.alert>
        @endif
        @if (in_array(session('listing_preview_result'), ['save', 'delete', 'archive', 'create'], true))
            <x-composite.toast :label="__('ui.toast.dismiss')">
                {{ __('workspace-preview.listings.preview_result') }}
            </x-composite.toast>
        @endif

        <section aria-labelledby="listing-results" class="grid gap-action" data-listing-surface>
            <div class="grid gap-field">
                @if ($isWorkspaceListing)
                    <x-ui.heading id="listing-results" level="2" size="subsection">{{ __('workspace-preview.directory.directory') }}</x-ui.heading>
                    <x-ui.text size="sm" tone="muted">{{ trans_choice('workspace-preview.directory.listing_total', $listing->total()) }}</x-ui.text>
                @else
                    <x-ui.heading id="listing-results" level="3" size="section">{{ __('workspace-preview.listings.results') }}</x-ui.heading>
                @endif
            </div>

            <x-composite.tables.table
                id="listing"
                :label="__('workspace-preview.listings.table_region')"
                :filter-action="$listingFormUrl"
                :filter-label="__('workspace-preview.listings.filters')"
                :reset-url="$hasFilters ? $clearUrl : null"
                :paginator="$listing"
                :page-sizes="[5, 10]"
                :query="$query"
                :compact-filters="$isWorkspaceListing"
                :compact-pager="$isWorkspaceListing"
                bulk-form="listing-bulk-form"
            >
                <x-slot:filterContext>
                    @foreach (array_intersect_key($query, array_flip(['name_filter', 'updated_filter'])) as $name => $value)
                        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                    @endforeach
                </x-slot:filterContext>
                <x-slot:search>
                    <div class="grid gap-field">
                        <div class="ds-search-label">
                            <x-ui.label for="listing-q">{{ __('workspace-preview.listings.search') }}</x-ui.label>
                            <x-ui.tooltip :label="__('workspace-preview.listings.search_help_label')" :text="__('workspace-preview.listings.filters_description')" popup-id="listing-search-help">
                                <x-ui.icon name="info" size="sm" />
                            </x-ui.tooltip>
                        </div>
                        <div class="ds-search-control">
                            <x-ui.icon name="search" size="sm" />
                            <x-ui.input id="listing-q" name="q" type="search" maxlength="100" :value="$filters['q']"
                                :placeholder="$isWorkspaceListing ? __('workspace-preview.directory.search_workspace') : null" enterkeyhint="search" />
                        </div>
                    </div>
                </x-slot:search>
                <x-slot:filters>
                    <div @class(['grid gap-field', 'workspace-filter-status' => $isWorkspaceListing])>
                        @if ($isWorkspaceListing)<x-ui.icon name="filter" size="sm" />@endif
                        <x-ui.label for="listing-status">{{ __('workspace-preview.listings.status') }}</x-ui.label>
                        <x-ui.select id="listing-status" name="status">
                            <option value="">{{ __($isWorkspaceListing ? 'workspace-preview.listings.status' : 'workspace-preview.listings.all_status') }}</option>
                            <option value="active" @selected($filters['status'] === 'active')>{{ __('workspace-preview.listings.active') }}</option>
                            <option value="archived" @selected($filters['status'] === 'archived')>{{ __('workspace-preview.listings.archived') }}</option>
                        </x-ui.select>
                    </div>
                    @if ($isWorkspaceListing)
                        <div class="grid gap-field">
                            <x-ui.label for="listing-visibility">{{ __('workspace-preview.listings.access') }}</x-ui.label>
                            <x-ui.select id="listing-visibility" name="visibility">
                                <option value="">{{ __('workspace-preview.listings.access') }}</option>
                                @foreach (['internal', 'restricted', 'public'] as $visibility)
                                    <option value="{{ $visibility }}" @selected($filters['visibility'] === $visibility)>{{ __('workspace-preview.directory.visibility_'.$visibility) }}</option>
                                @endforeach
                            </x-ui.select>
                        </div>
                    @else
                        <div class="grid gap-field">
                            <x-ui.label for="listing-view">{{ __('workspace-preview.listings.view') }}</x-ui.label>
                            <x-ui.select id="listing-view" name="view">
                                <option value="all">{{ __('workspace-preview.listings.all_view') }}</option>
                                <option value="managed" @selected($filters['view'] === 'managed')>{{ __('workspace-preview.listings.managed_view') }}</option>
                            </x-ui.select>
                        </div>
                    @endif
                </x-slot:filters>
                <x-slot:fields>
                    @if ($isWorkspaceListing)
                        <details class="ds-column-filter workspace-range-filter">
                            <summary class="ui-button ui-button--outline ui-button--md">
                                <x-ui.icon name="clock" size="sm" />
                                {{ __('workspace-preview.directory.range_sort') }}
                                <x-ui.icon name="chevron-down" size="sm" />
                            </summary>
                            <div data-column-filter-panel class="workspace-range-fields">
                                <div class="grid gap-field">
                                    <x-ui.label for="listing-view">{{ __('workspace-preview.listings.view') }}</x-ui.label>
                                    <x-ui.select id="listing-view" name="view">
                                        <option value="all">{{ __('workspace-preview.listings.all_view') }}</option>
                                        <option value="managed" @selected($filters['view'] === 'managed')>{{ __('workspace-preview.listings.managed_view') }}</option>
                                    </x-ui.select>
                                </div>
                    @endif
                    <x-ui.date-picker variant="range" id="listing-from" name="from" end-name="to" :label="__('ui.date.range_label')" :value="$filters['from']" :end-value="$filters['to']" />
                    <div class="grid gap-field">
                        <x-ui.label for="listing-sort">{{ __('workspace-preview.listings.sort_by') }}</x-ui.label>
                        <x-ui.select id="listing-sort" name="sort">
                            <option value="name" @selected($filters['sort'] === 'name')>{{ __('workspace-preview.listings.name') }}</option>
                            <option value="status" @selected($filters['sort'] === 'status')>{{ __('workspace-preview.listings.status') }}</option>
                            <option value="updated" @selected($filters['sort'] === 'updated')>{{ __('workspace-preview.listings.updated') }}</option>
                        </x-ui.select>
                    </div>
                    <div class="grid gap-field">
                        <x-ui.label for="listing-direction">{{ __('workspace-preview.listings.sort_direction') }}</x-ui.label>
                        <x-ui.select id="listing-direction" name="dir">
                            <option value="asc" @selected($filters['dir'] === 'asc')>{{ __('workspace-preview.listings.ascending') }}</option>
                            <option value="desc" @selected($filters['dir'] === 'desc')>{{ __('workspace-preview.listings.descending') }}</option>
                        </x-ui.select>
                    </div>
                    @if ($isWorkspaceListing)
                            </div>
                        </details>
                    @endif
                </x-slot:fields>
                @if ($listing->isNotEmpty())
                    <x-slot:actions>
                        <form id="listing-bulk-form" action="{{ $actionUrl }}" method="post" class="ds-bulk" data-listing-form>
                            @csrf
                            <input type="hidden" name="intent" value="archive">
                            <x-ui.text size="sm" tone="muted" aria-live="polite" data-table-selection-count data-count-template="{{ __($isWorkspaceListing ? 'workspace-preview.directory.selected_count' : 'ui.table.selected_count') }}"></x-ui.text>
                            <x-ui.button type="submit" variant="secondary" :leading-icon="$isWorkspaceListing ? 'archive' : null" data-table-bulk-submit>{{ __('workspace-preview.listings.archive_selected') }}</x-ui.button>
                            <p data-listing-pending hidden role="status">{{ __('workspace-preview.listings.pending') }}</p>
                        </form>
                    </x-slot:actions>
                @endif
                <x-slot:head>
                    <tr>
                        <th scope="col" class="ds-table__control">
                            <span class="sr-only">{{ __('workspace-preview.listings.selection') }}</span>
                            @if ($isWorkspaceListing)<label class="workspace-choice">@endif
                            <x-ui.checkbox :aria-label="__('workspace-preview.listings.select_page')" data-table-select-all hidden disabled />
                            @if ($isWorkspaceListing)</label>@endif
                        </th>
                        @foreach (['name' => 'name_filter', 'status' => 'status', 'updated' => 'updated_filter'] as $column => $parameter)
                            @if ($isWorkspaceListing && $column === 'updated')
                                <th scope="col" class="workspace-listing-meta">{{ __('workspace-preview.listings.access') }}</th>
                                <th scope="col" class="workspace-listing-meta">{{ __('workspace-preview.directory.owner') }}</th>
                            @endif
                            <x-composite.tables.sort-header
                                :class="match ($column) { 'status' => 'w-24 sm:w-36 workspace-listing-status', 'updated' => 'hidden w-40 sm:table-cell', default => '' }"
                                :direction="$sortState($column)"
                                :href="$column === 'status' ? null : $sortUrl($column)"
                                :filtered="$filters[$parameter] !== null"
                            >
                                @if ($isWorkspaceListing && $column === 'name')
                                    <span class="workspace-column-name">{{ __('workspace-preview.directory.name') }}</span>
                                    <span class="workspace-column-name-compact" aria-hidden="true">{{ __('workspace-preview.listings.name') }}</span>
                                @else
                                    {{ __('workspace-preview.listings.'.$column) }}
                                @endif
                                @if ($column !== 'updated')
                                    <x-slot:filter>
                                        @php
                                            $filterLabel = __('workspace-preview.listings.filter_column', ['column' => __('workspace-preview.listings.'.$column)]);
                                        @endphp
                                        <div data-column-filter-panel>
                                            <form method="get" action="{{ $listingFormUrl }}">
                                                @foreach (array_diff_key($query, [$parameter => true, 'page' => true]) as $name => $value)
                                                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                                                @endforeach
                                                <x-ui.label :for="'listing-column-'.$column">{{ $filterLabel }}</x-ui.label>
                                                <x-ui.select :id="'listing-column-'.$column" :name="$parameter" size="sm" :searchable="$column === 'name'">
                                                    <option value="">{{ __('workspace-preview.listings.all_column_values') }}</option>
                                                    @foreach ($columnOptions[$column] as $value)
                                                        <option value="{{ $value }}" @selected($filters[$parameter] === $value)>{{ $column === 'status' ? __('workspace-preview.listings.'.$value) : $value }}</option>
                                                    @endforeach
                                                </x-ui.select>
                                                <div class="ds-column-filter__actions">
                                                    @if ($column === 'name')
                                                        @php
                                                            $sortDescending = $sortState($column) === 'ascending';
                                                            $sortLabel = __('workspace-preview.listings.'.($sortDescending ? 'descending' : 'ascending'));
                                                        @endphp
                                                        <x-ui.button :href="$sortUrl($column)" :leading-icon="$sortDescending ? 'sort-down' : 'sort-up'" variant="outline" size="sm">
                                                            {{ __('ui.table.sort_action', ['direction' => $sortLabel]) }}
                                                        </x-ui.button>
                                                    @endif
                                                    <x-ui.button type="submit" size="sm" variant="secondary">{{ __('ui.table.apply_filters') }}</x-ui.button>
                                                </div>
                                            </form>
                                        </div>
                                    </x-slot:filter>
                                @endif
                            </x-composite.tables.sort-header>
                        @endforeach
                        <th scope="col" class="ds-table__control ds-table__actions"><span @unless ($isWorkspaceListing) class="sr-only" @endunless>{{ __('workspace-preview.listings.actions') }}</span></th>
                    </tr>
                </x-slot:head>
                @foreach ($listing as $row)
                    @php
                        $detailOpen = $mode === 'detail' && $selected['id'] === $row['id'];
                        $detailId = 'listing-detail-row-'.$row['id'];
                        $rowId = 'listing-row-'.$row['id'];
                    @endphp
                    <tr id="{{ $rowId }}">
                        <td class="ds-table__control">
                            @if ($isWorkspaceListing)<label class="workspace-choice">@endif
                            <x-ui.checkbox name="ids[]" :value="$row['id']" form="listing-bulk-form" data-table-row-choice :aria-label="__('workspace-preview.listings.select_row', ['name' => $row['name']])" :disabled="! $row['manageable']" />
                            @if ($isWorkspaceListing)</label>@endif
                        </td>
                        <th scope="row">
                            @if ($isWorkspaceListing)
                                @include('pages.workspace.components.row-identity')
                            @else
                                <span>{{ $row['name'] }}</span>
                                <time class="block text-muted-foreground sm:hidden" datetime="{{ $row['updated'] }}">{{ $row['updated'] }}</time>
                            @endif
                        </th>
                        @if ($isWorkspaceListing)
                            @include('pages.workspace.components.row-meta')
                        @else
                            <td><x-ui.badge :variant="$row['status'] === 'active' ? 'success' : 'default'">{{ __('workspace-preview.listings.'.$row['status']) }}</x-ui.badge></td>
                            <td class="hidden sm:table-cell"><time datetime="{{ $row['updated'] }}">{{ $row['updated'] }}</time></td>
                        @endif
                        <td class="ds-table__control">
                            <x-composite.tables.action-menu
                                :label="__('workspace-preview.listings.actions')"
                                :accessible-label="__('workspace-preview.listings.actions_for', ['name' => $row['name']])"
                                :trigger-id="'listing-menu-'.$row['id']"
                                :detail-id="$detailId"
                                :detail-url="$detailOpen ? $listingUrl().'#'.$rowId : $modeUrl('detail', $row['id'])"
                                :detail-label="__('workspace-preview.listings.details_for', ['name' => $row['name']])"
                                :close-detail-label="__('workspace-preview.listings.hide_details_for', ['name' => $row['name']])"
                                :detail-open="$detailOpen"
                            >
                                @if ($isWorkspaceListing)
                                    <a class="workspace-listing-mobile-detail" href="{{ $detailOpen ? $listingUrl().'#'.$rowId : $modeUrl('detail', $row['id']) }}">
                                        {{ __($detailOpen ? 'workspace-preview.listings.hide_details_for' : 'workspace-preview.listings.details_for', ['name' => $row['name']]) }}
                                    </a>
                                @endif
                                @if ($row['manageable'])
                                    <a href="{{ $modeUrl('edit', $row['id']) }}">{{ __('workspace-preview.listings.edit') }}</a>
                                    <a class="ds-action-menu__danger" href="{{ $modeUrl('confirm', $row['id']) }}">{{ __('workspace-preview.listings.delete') }}</a>
                                @else
                                    <span>{{ __('workspace-preview.listings.read_only') }}</span>
                                @endif
                            </x-composite.tables.action-menu>
                        </td>
                    </tr>
                    <tr id="{{ $detailId }}" class="ds-table__detail" data-table-details-row @if (! $detailOpen) hidden @endif>
                        <td colspan="4">
                            @if ($isWorkspaceListing)
                                <div class="ds-table__detail-content">
                                    <x-ui.text strong size="sm">{{ __('workspace-preview.directory.detail') }}</x-ui.text>
                                    <x-ui.text size="sm" tone="muted">{{ $row['description'] }}</x-ui.text>
                                    <span class="workspace-mobile-workspace-id">{{ __('workspace-preview.directory.workspace_id') }} · {{ sprintf('WS-%04d', $row['id']) }}</span>
                                </div>
                            @else
                            <div class="ds-table__detail-content">
                                <x-ui.text strong size="sm">{{ __('workspace-preview.listings.details') }}</x-ui.text>
                                <x-ui.text size="sm" tone="muted">{{ $row['description'] ?: __('workspace-preview.listings.no_description') }}</x-ui.text>
                                <dl class="ds-table__detail-meta">
                                    <div><dt>{{ __('workspace-preview.listings.updated') }}</dt><dd><time datetime="{{ $row['updated'] }}">{{ $row['updated'] }}</time></dd></div>
                                    @if ($isWorkspaceListing)
                                        <div><dt>{{ __('workspace-preview.directory.owner') }}</dt><dd>{{ $row['owner'] }}</dd></div>
                                        <div><dt>{{ __('workspace-preview.listings.access') }}</dt><dd>{{ __('workspace-preview.directory.visibility_'.$row['visibility']) }}</dd></div>
                                    @endif
                                    @unless ($row['manageable'])
                                        <div><dt>{{ __('workspace-preview.listings.access') }}</dt><dd>{{ __('workspace-preview.listings.read_only_help') }}</dd></div>
                                    @endunless
                                </dl>
                            </div>
                            @endif
                        </td>
                        @if ($isWorkspaceListing)
                            <td class="workspace-listing-meta">
                                <dl class="workspace-workspace-id"><dt>{{ __('workspace-preview.directory.workspace_id') }}</dt><dd>{{ sprintf('WS-%04d', $row['id']) }}</dd></dl>
                            </td>
                            <td class="workspace-listing-meta" aria-hidden="true"></td>
                        @endif
                        <td class="hidden sm:table-cell" aria-hidden="true"></td>
                    </tr>
                @endforeach
                @if ($listing->isEmpty())
                    <x-slot:empty>
                        <x-composite.state variant="filtered" presentation="centered" :level="4" :title="__('workspace-preview.listings.no_matches')">
                            <x-slot:icon><x-ui.icon name="search-x" size="lg" /></x-slot:icon>
                            <x-ui.text tone="muted" size="sm">{{ __('workspace-preview.listings.no_matches_help') }}</x-ui.text>
                            @if ($hasFilters)
                                <x-slot:actions>
                                    <x-ui.button :href="$clearUrl" variant="outline" size="sm" leading-icon="filter-x">{{ __('workspace-preview.listings.clear') }}</x-ui.button>
                                </x-slot:actions>
                            @endif
                        </x-composite.state>
                    </x-slot:empty>
                @endif
            </x-composite.tables.table>

        </section>

        @if ($mode === 'confirm' && $selected)
            <x-composite.dialog :title="__('workspace-preview.listings.confirm_title')" label-id="listing-confirm" :return-url="$returnUrl" variant="confirm" :level="3" aria-describedby="listing-confirm-description">
                <x-ui.text id="listing-confirm-description">{{ __('workspace-preview.listings.confirm_copy', ['name' => $selected['name']]) }}</x-ui.text>
                <form method="post" action="{{ $actionUrl }}" data-listing-form>
                    @csrf
                    <input type="hidden" name="intent" value="delete">
                    <input type="hidden" name="id" value="{{ $selected['id'] }}">
                    <div class="ds-actions">
                        <a class="ds-action-link" data-overlay-initial href="{{ $returnUrl }}">{{ __('workspace-preview.listings.cancel') }}</a>
                        <x-ui.button type="submit" variant="destructive">{{ __('workspace-preview.listings.delete') }}</x-ui.button>
                    </div>
                    <p data-listing-pending hidden role="status">{{ __('workspace-preview.listings.pending') }}</p>
                </form>
            </x-composite.dialog>
        @endif
    @endif
</section>
