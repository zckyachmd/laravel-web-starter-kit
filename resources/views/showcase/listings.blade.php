<!doctype html>
@php
    $listingUrl = fn (array $overrides = []) => route('dev.listings', array_replace($query, $overrides));
    $actionUrl = route('dev.listings.store', $query);
    $modeUrl = fn (string $name, int $row) => $listingUrl(['mode' => $name, 'row' => $row]).(in_array($name, ['detail', 'confirm'], true) ? '#listing-'.$name : '');
    $sortUrl = fn (string $column) => route('dev.listings', array_replace(array_diff_key($query, ['page' => true]), [
        'sort' => $column, 'dir' => $filters['sort'] === $column && $filters['dir'] === 'asc' ? 'desc' : 'asc',
    ]));
    $returnUrl = $listingUrl().($selected ? '#listing-actions-'.$selected['id'] : '');
    $sortState = fn (string $column) => $filters['sort'] !== $column ? 'none' : ($filters['dir'] === 'asc' ? 'ascending' : 'descending');
@endphp
<html lang="{{ app()->getLocale() }}" data-theme="system" data-density="comfortable" data-palette="neutral" data-accent="zinc">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="light dark">
    <title>{{ __('listings.heading') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body data-listing-preview class="min-h-screen bg-background text-foreground">
    <header class="border-b border-border bg-surface">
        <div class="mx-auto flex max-w-workspace flex-wrap items-center gap-2 px-page-inline py-3">
            <x-ui.text size="sm" strong>{{ __('design-system.title') }}</x-ui.text>
            <x-ui.text size="xs" tone="muted">{{ __('listings.preview_only') }}</x-ui.text>
        </div>
    </header>

    <main class="mx-auto grid max-w-workspace gap-section px-page-inline py-section">
        @if ($mode === 'edit' && $selected)
            <div class="grid gap-field">
                <a class="ds-text-link" href="{{ $returnUrl }}">{{ __('listings.back') }}</a>
                <x-ui.heading level="1" size="title">{{ __('listings.edit_heading') }}</x-ui.heading>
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
                <x-ui.heading level="1" size="title">{{ __('listings.heading') }}</x-ui.heading>
                <x-ui.text tone="muted" class="max-w-reading">{{ __('listings.intro') }}</x-ui.text>
            </div>

            @if ($errors->any())
                <x-ui.alert variant="danger" role="alert">{{ __('listings.invalid_request') }} {{ $errors->first() }}</x-ui.alert>
            @endif
            @if (in_array(session('listing_preview_result'), ['save', 'delete', 'archive'], true))
                <x-composite.toast :label="__('listings.dismiss')">
                    {{ __('listings.result_'.session('listing_preview_result')) }}
                </x-composite.toast>
            @endif

            <section aria-labelledby="listing-results" class="grid gap-panel" data-listing-surface>
                <div class="grid gap-field">
                    <x-ui.heading id="listing-results" level="2" size="section">{{ __('listings.results') }}</x-ui.heading>
                    <x-ui.text tone="muted" size="sm">{{ trans_choice('listings.count', $listing->total()) }}</x-ui.text>
                </div>

                <x-composite.table-toolbar :action="route('dev.listings')" :label="__('listings.filters')">
                    <x-slot:search>
                        <div class="grid gap-field">
                            <div class="ds-search-label">
                                <x-ui.label for="listing-q">{{ __('listings.search') }}</x-ui.label>
                                <x-composite.tooltip :label="__('listings.search_help_label')" :text="__('listings.filters_description')" popup-id="listing-search-help">
                                    <x-ui.icon name="info" />
                                </x-composite.tooltip>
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
                    <x-slot:advanced>
                        <details class="ds-filter-details" @if($filters['from'] || $filters['to']) open @endif>
                            <summary>
                                <x-ui.icon name="sliders" size="sm" />
                                <span>{{ __('listings.date_range') }}</span>
                                <x-ui.icon class="ds-disclosure-chevron" name="chevron-down" size="sm" />
                            </summary>
                            <div class="ds-date-range">
                                <div class="grid gap-field">
                                    <x-ui.label for="listing-from">{{ __('listings.from') }}</x-ui.label>
                                    <x-ui.input id="listing-from" type="date" name="from" :value="$filters['from']" />
                                </div>
                                <div class="grid gap-field">
                                    <x-ui.label for="listing-to">{{ __('listings.to') }}</x-ui.label>
                                    <x-ui.input id="listing-to" type="date" name="to" :value="$filters['to']" />
                                </div>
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
                            </div>
                        </details>
                    </x-slot:advanced>
                    <x-slot:actions>
                        <a class="ds-toolbar-reset" href="{{ route('dev.listings') }}">
                            <x-ui.icon name="reset" size="sm" />
                            {{ __('listings.clear') }}
                        </a>
                        <x-ui.button type="submit">{{ __('listings.apply') }}</x-ui.button>
                    </x-slot:actions>
                    <input type="hidden" name="per_page" value="{{ $filters['per_page'] }}">
                </x-composite.table-toolbar>

                @if ($listing->isEmpty())
                    <x-composite.state :variant="$hasAnyRows ? 'filtered' : 'empty'" :title="__($hasAnyRows ? 'listings.no_matches' : 'listings.no_rows')">
                        <x-ui.text tone="muted">{{ __($hasAnyRows ? 'listings.no_matches_help' : 'listings.no_rows_help') }}</x-ui.text>
                        @if ($hasAnyRows)<a class="ds-text-link" href="{{ route('dev.listings') }}">{{ __('listings.clear') }}</a>@endif
                    </x-composite.state>
                @else
                    <form id="listing-bulk-form" action="{{ $actionUrl }}" method="post" class="ds-bulk" data-listing-form>
                        @csrf
                        <input type="hidden" name="intent" value="archive">
                        <x-ui.text size="sm" tone="muted">{{ __('listings.bulk_help') }}</x-ui.text>
                        <x-ui.button type="submit" variant="secondary">{{ __('listings.archive_selected') }}</x-ui.button>
                        <p data-listing-pending hidden role="status">{{ __('listings.pending') }}</p>
                    </form>
                    <x-composite.data-table :label="__('listings.table_region')">
                        <x-slot:head>
                            <tr>
                                <th scope="col" class="ds-table__control"><span class="sr-only">{{ __('listings.selection') }}</span></th>
                                <x-composite.sort-header :direction="$sortState('name')" :href="$sortUrl('name')">{{ __('listings.name') }}</x-composite.sort-header>
                                <x-composite.sort-header :direction="$sortState('status')" :href="$sortUrl('status')">{{ __('listings.status') }}</x-composite.sort-header>
                                <x-composite.sort-header class="hidden sm:table-cell" :direction="$sortState('updated')" :href="$sortUrl('updated')">{{ __('listings.updated') }}</x-composite.sort-header>
                                <th scope="col" class="ds-table__control"><span class="sr-only">{{ __('listings.actions') }}</span></th>
                            </tr>
                        </x-slot:head>
                        @foreach ($listing as $row)
                            <tr>
                                <td class="ds-table__control">
                                    <x-ui.checkbox name="ids[]" :value="$row['id']" form="listing-bulk-form" :aria-label="__('listings.select_row', ['name' => $row['name']])" :disabled="! $row['manageable']" />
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
                                    <x-composite.action-menu :label="__('listings.actions')" :accessible-label="__('listings.actions_for', ['name' => $row['name']])">
                                        <a id="listing-actions-{{ $row['id'] }}" href="{{ $modeUrl('detail', $row['id']) }}">{{ __('listings.details') }}</a>
                                        @if ($row['manageable'])
                                            <a href="{{ $modeUrl('edit', $row['id']) }}">{{ __('listings.edit') }}</a>
                                            <a class="ds-action-menu__danger" href="{{ $modeUrl('confirm', $row['id']) }}">{{ __('listings.delete') }}</a>
                                        @else
                                            <span>{{ __('listings.read_only') }}</span>
                                        @endif
                                    </x-composite.action-menu>
                                </td>
                            </tr>
                        @endforeach
                    </x-composite.data-table>
                @endif

                <x-composite.pagination :paginator="$listing">
                    <x-slot:pageSize>
                        <form class="ds-page-size" method="get" action="{{ route('dev.listings') }}" aria-label="{{ __('ui.table_page_size_form') }}">
                            @foreach (array_diff_key($query, ['page' => true, 'per_page' => true]) as $key => $value)
                                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                            @endforeach
                            <x-ui.label for="listing-per-page">{{ __('ui.table_page_size') }}</x-ui.label>
                            <x-ui.select id="listing-per-page" name="per_page" size="sm">
                                <option value="5" @selected((int) $filters['per_page'] === 5)>5</option>
                                <option value="10" @selected((int) $filters['per_page'] === 10)>10</option>
                            </x-ui.select>
                            <x-ui.button type="submit" variant="secondary" size="sm">{{ __('ui.table_apply_page_size') }}</x-ui.button>
                        </form>
                    </x-slot:pageSize>
                </x-composite.pagination>
            </section>

            @if ($mode === 'detail' && $selected)
                <x-composite.dialog :title="$selected['name']" label-id="listing-detail" :return-url="$returnUrl" variant="drawer">
                    <x-ui.text>{{ $selected['description'] ?: __('listings.no_description') }}</x-ui.text>
                    <x-ui.text tone="muted">{{ __('listings.updated') }}: {{ $selected['updated'] }}</x-ui.text>
                    @unless ($selected['manageable'])
                        <x-composite.state variant="forbidden" :title="__('listings.read_only')">
                            <x-ui.text tone="muted">{{ __('listings.read_only_help') }}</x-ui.text>
                        </x-composite.state>
                    @endunless
                    <a class="ds-text-link" data-listing-initial href="{{ $returnUrl }}">{{ __('listings.close') }}</a>
                </x-composite.dialog>
            @elseif ($mode === 'confirm' && $selected)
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
    </main>
</body>
</html>
