@php
    $listingUrl = fn (array $overrides = []) => route('dev.design-system', array_replace($query, $overrides));
    $clearUrl = $listingUrl(['q' => null, 'status' => null, 'view' => null, 'from' => null, 'to' => null, 'page' => null]).'#listing-preview';
    $listingFormUrl = route('dev.design-system').'#listing-preview';
    $actionUrl = route('dev.design-system.listing-action', $query);
    $modeUrl = fn (string $name, int $row) => $listingUrl(['mode' => $name, 'row' => $row]).($name === 'confirm' ? '#listing-confirm' : ($name === 'detail' ? '#listing-row-'.$row : '#listing-preview'));
    $sortUrl = fn (string $column) => route('dev.design-system', array_replace(array_diff_key($query, ['page' => true]), [
        'sort' => $column, 'dir' => $filters['sort'] === $column && $filters['dir'] === 'asc' ? 'desc' : 'asc',
    ])).'#listing-preview';
    $returnUrl = $listingUrl().($selected ? '#listing-menu-'.$selected['id'] : '#listing-preview');
    $sortState = fn (string $column) => $filters['sort'] !== $column ? 'none' : ($filters['dir'] === 'asc' ? 'ascending' : 'descending');
@endphp
<section id="listing-preview" data-listing-preview class="grid min-w-0 gap-group">
    @if ($mode === 'edit' && $selected)
        <div class="grid gap-field">
            <a class="ds-text-link" href="{{ $returnUrl }}">{{ __('listings.back') }}</a>
            <x-ui.heading level="2" size="title">{{ __('listings.edit_heading') }}</x-ui.heading>
            <x-ui.text tone="muted">{{ __('listings.session_only') }}</x-ui.text>
        </div>
        @if ($errors->any())
            <x-ui.alert variant="danger" id="listing-error-summary" role="alert">
                <p>{{ __('listings.fix_errors') }}</p>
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
                <input type="hidden" name="intent" value="save">
                <input type="hidden" name="id" value="{{ $selected['id'] }}">
                <div class="grid gap-field">
                    <x-ui.label for="edit-name" required>{{ __('listings.name') }}</x-ui.label>
                    <x-ui.input id="edit-name" name="name" maxlength="80" :value="old('name', $selected['name'])" :error="$errors->first('name')" required />
                    @error('name')<x-ui.field-error for="edit-name">{{ $message }}</x-ui.field-error>@enderror
                </div>
                <div class="grid gap-field">
                    <x-ui.label for="edit-description">{{ __('listings.description') }}</x-ui.label>
                    <x-ui.textarea id="edit-description" name="description" maxlength="240" :error="$errors->first('description')">{{ old('description', $selected['description']) }}</x-ui.textarea>
                    @error('description')<x-ui.field-error for="edit-description">{{ $message }}</x-ui.field-error>@enderror
                </div>
                <div class="ds-actions">
                    <a class="ds-action-link" href="{{ $returnUrl }}">{{ __('listings.cancel') }}</a>
                    <x-ui.button type="submit">{{ __('listings.save') }}</x-ui.button>
                </div>
                <p data-listing-pending hidden role="status">{{ __('listings.pending') }}</p>
            </form>
        </x-composite.card>
    @else
        <div class="grid gap-field">
            <x-ui.heading level="2" size="title">{{ __('listings.heading') }}</x-ui.heading>
            <x-ui.text tone="muted" class="max-w-reading">{{ __('listings.intro') }}</x-ui.text>
        </div>

        @if ($errors->any())
            <x-ui.alert variant="danger" role="alert">{{ __('listings.invalid_request') }} {{ $errors->first() }}</x-ui.alert>
        @endif
        @if (in_array(session('listing_preview_result'), ['save', 'delete', 'archive'], true))
            <x-composite.toast :label="__('listings.dismiss')">
                {{ __('listings.preview_result') }}
            </x-composite.toast>
        @endif

        <section aria-labelledby="listing-results" class="grid gap-action" data-listing-surface>
            <div class="grid gap-field">
                <x-ui.heading id="listing-results" level="3" size="section">{{ __('listings.results') }}</x-ui.heading>
            </div>

            <x-composite.tables.table
                id="listing"
                :label="__('listings.table_region')"
                :filter-action="$listingFormUrl"
                :filter-label="__('listings.filters')"
                :reset-url="$hasFilters ? $clearUrl : null"
                :paginator="$listing"
                :page-sizes="[5, 10]"
                :query="$query"
                bulk-form="listing-bulk-form"
            >
                <x-slot:search>
                    <div class="grid gap-field">
                        <div class="ds-search-label">
                            <x-ui.label for="listing-q">{{ __('listings.search') }}</x-ui.label>
                            <x-ui.tooltip :label="__('listings.search_help_label')" :text="__('listings.filters_description')" popup-id="listing-search-help">
                                <x-ui.icon name="info" size="sm" />
                            </x-ui.tooltip>
                        </div>
                        <div class="ds-search-control">
                            <x-ui.icon name="search" size="sm" />
                            <x-ui.input id="listing-q" name="q" type="search" maxlength="100" :value="$filters['q']" />
                        </div>
                    </div>
                </x-slot:search>
                <x-slot:filters>
                    <div class="grid gap-field">
                        <x-ui.label for="listing-status">{{ __('listings.status') }}</x-ui.label>
                        <x-ui.select id="listing-status" name="status">
                            <option value="">{{ __('listings.all_status') }}</option>
                            <option value="active" @selected($filters['status'] === 'active')>{{ __('listings.active') }}</option>
                            <option value="archived" @selected($filters['status'] === 'archived')>{{ __('listings.archived') }}</option>
                        </x-ui.select>
                    </div>
                    <div class="grid gap-field">
                        <x-ui.label for="listing-view">{{ __('listings.view') }}</x-ui.label>
                        <x-ui.select id="listing-view" name="view">
                            <option value="all">{{ __('listings.all_view') }}</option>
                            <option value="managed" @selected($filters['view'] === 'managed')>{{ __('listings.managed_view') }}</option>
                        </x-ui.select>
                    </div>
                </x-slot:filters>
                <x-slot:fields>
                    <x-ui.date-picker variant="range" id="listing-from" name="from" end-name="to" :label="__('date-picker.range_label')" :value="$filters['from']" :end-value="$filters['to']" />
                    <div class="grid gap-field">
                        <x-ui.label for="listing-sort">{{ __('listings.sort_by') }}</x-ui.label>
                        <x-ui.select id="listing-sort" name="sort">
                            <option value="name" @selected($filters['sort'] === 'name')>{{ __('listings.name') }}</option>
                            <option value="status" @selected($filters['sort'] === 'status')>{{ __('listings.status') }}</option>
                            <option value="updated" @selected($filters['sort'] === 'updated')>{{ __('listings.updated') }}</option>
                        </x-ui.select>
                    </div>
                    <div class="grid gap-field">
                        <x-ui.label for="listing-direction">{{ __('listings.sort_direction') }}</x-ui.label>
                        <x-ui.select id="listing-direction" name="dir">
                            <option value="asc" @selected($filters['dir'] === 'asc')>{{ __('listings.ascending') }}</option>
                            <option value="desc" @selected($filters['dir'] === 'desc')>{{ __('listings.descending') }}</option>
                        </x-ui.select>
                    </div>
                </x-slot:fields>
                @if ($listing->isNotEmpty())
                    <x-slot:actions>
                        <form id="listing-bulk-form" action="{{ $actionUrl }}" method="post" class="ds-bulk" data-listing-form>
                            @csrf
                            <input type="hidden" name="intent" value="archive">
                            <x-ui.text size="sm" tone="muted" aria-live="polite" data-table-selection-count data-count-template="{{ __('ui.table_selected_count') }}"></x-ui.text>
                            <x-ui.button type="submit" variant="secondary" data-table-bulk-submit>{{ __('listings.archive_selected') }}</x-ui.button>
                            <p data-listing-pending hidden role="status">{{ __('listings.pending') }}</p>
                        </form>
                    </x-slot:actions>
                @endif
                <x-slot:head>
                    <tr>
                        <th scope="col" class="ds-table__control">
                            <span class="sr-only">{{ __('listings.selection') }}</span>
                            <x-ui.checkbox :aria-label="__('listings.select_page')" data-table-select-all hidden disabled />
                        </th>
                        <x-composite.tables.sort-header :direction="$sortState('name')" :href="$sortUrl('name')">{{ __('listings.name') }}</x-composite.tables.sort-header>
                        <x-composite.tables.sort-header class="w-24 sm:w-36" :direction="$sortState('status')" :href="$sortUrl('status')">{{ __('listings.status') }}</x-composite.tables.sort-header>
                        <x-composite.tables.sort-header class="hidden w-40 sm:table-cell" :direction="$sortState('updated')" :href="$sortUrl('updated')">{{ __('listings.updated') }}</x-composite.tables.sort-header>
                        <th scope="col" class="ds-table__control ds-table__actions"><span class="sr-only">{{ __('listings.actions') }}</span></th>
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
                            <x-ui.checkbox name="ids[]" :value="$row['id']" form="listing-bulk-form" data-table-row-choice :aria-label="__('listings.select_row', ['name' => $row['name']])" :disabled="! $row['manageable']" />
                        </td>
                        <th scope="row">
                            <span>{{ $row['name'] }}</span>
                            <time class="block text-muted-foreground sm:hidden" datetime="{{ $row['updated'] }}">{{ $row['updated'] }}</time>
                        </th>
                        <td>
                            <x-ui.badge :variant="$row['status'] === 'active' ? 'success' : 'default'">{{ __('listings.'.$row['status']) }}</x-ui.badge>
                        </td>
                        <td class="hidden sm:table-cell"><time datetime="{{ $row['updated'] }}">{{ $row['updated'] }}</time></td>
                        <td class="ds-table__control">
                            <x-composite.tables.action-menu
                                :label="__('listings.actions')"
                                :accessible-label="__('listings.actions_for', ['name' => $row['name']])"
                                :trigger-id="'listing-menu-'.$row['id']"
                                :detail-id="$detailId"
                                :detail-url="$detailOpen ? $listingUrl().'#'.$rowId : $modeUrl('detail', $row['id'])"
                                :detail-label="__('listings.details_for', ['name' => $row['name']])"
                                :close-detail-label="__('listings.hide_details_for', ['name' => $row['name']])"
                                :detail-open="$detailOpen"
                            >
                                @if ($row['manageable'])
                                    <a href="{{ $modeUrl('edit', $row['id']) }}">{{ __('listings.edit') }}</a>
                                    <a class="ds-action-menu__danger" href="{{ $modeUrl('confirm', $row['id']) }}">{{ __('listings.delete') }}</a>
                                @else
                                    <span>{{ __('listings.read_only') }}</span>
                                @endif
                            </x-composite.tables.action-menu>
                        </td>
                    </tr>
                    <tr id="{{ $detailId }}" class="ds-table__detail" data-table-details-row @if (! $detailOpen) hidden @endif>
                        <td colspan="4">
                            <div class="ds-table__detail-content">
                                <x-ui.text strong size="sm">{{ __('listings.details') }}</x-ui.text>
                                <x-ui.text size="sm" tone="muted">{{ $row['description'] ?: __('listings.no_description') }}</x-ui.text>
                                <dl class="ds-table__detail-meta">
                                    <div><dt>{{ __('listings.updated') }}</dt><dd><time datetime="{{ $row['updated'] }}">{{ $row['updated'] }}</time></dd></div>
                                    @unless ($row['manageable'])
                                        <div><dt>{{ __('listings.access') }}</dt><dd>{{ __('listings.read_only_help') }}</dd></div>
                                    @endunless
                                </dl>
                            </div>
                        </td>
                        <td class="hidden sm:table-cell" aria-hidden="true"></td>
                    </tr>
                @endforeach
                @if ($listing->isEmpty())
                    <x-slot:empty>
                        <x-composite.state variant="filtered" presentation="centered" :level="4" :title="__('listings.no_matches')">
                            <x-slot:icon><x-ui.icon name="search-x" size="lg" /></x-slot:icon>
                            <x-ui.text tone="muted" size="sm">{{ __('listings.no_matches_help') }}</x-ui.text>
                            @if ($hasFilters)
                                <x-slot:actions>
                                    <x-ui.button :href="$clearUrl" variant="outline" size="sm" leading-icon="filter-x">{{ __('listings.clear') }}</x-ui.button>
                                </x-slot:actions>
                            @endif
                        </x-composite.state>
                    </x-slot:empty>
                @endif
            </x-composite.tables.table>

        </section>

        @if ($mode === 'confirm' && $selected)
            <x-composite.dialog :title="__('listings.confirm_title')" label-id="listing-confirm" :return-url="$returnUrl" variant="confirm">
                <x-ui.text>{{ __('listings.confirm_copy', ['name' => $selected['name']]) }}</x-ui.text>
                <form method="post" action="{{ $actionUrl }}" data-listing-form>
                    @csrf
                    <input type="hidden" name="intent" value="delete">
                    <input type="hidden" name="id" value="{{ $selected['id'] }}">
                    <div class="ds-actions">
                        <a class="ds-action-link" data-listing-initial href="{{ $returnUrl }}">{{ __('listings.cancel') }}</a>
                        <x-ui.button type="submit" variant="destructive">{{ __('listings.delete') }}</x-ui.button>
                    </div>
                    <p data-listing-pending hidden role="status">{{ __('listings.pending') }}</p>
                </form>
            </x-composite.dialog>
        @endif
    @endif
</section>
