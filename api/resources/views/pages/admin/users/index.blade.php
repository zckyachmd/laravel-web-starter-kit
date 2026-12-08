<x-pages::workspace.components.admin-shell :logout-url="route('logout')" :title="__('admin-users.title')" :locale-query="$filters"
    :page-assets="['resources/css/pages/admin/users.css']">
    <header class="app-shell-page-heading">
        <div class="grid gap-field">
            <x-ui.heading level="1" size="display">{{ __('admin-users.title') }}</x-ui.heading>
            <x-ui.text tone="muted">{{ __('admin-users.description') }}</x-ui.text>
        </div>
    </header>

    @if ($errors->getBag('userDirectoryFilters')->any())
        <x-ui.alert variant="warning" data-user-directory-filter-feedback>
            <strong>{{ __('admin-users.filters_reset_title') }}</strong>
            <p>{{ __('admin-users.filters_reset_description') }}</p>
        </x-ui.alert>
    @endif

    <x-composite.card class="min-w-0">
        <x-composite.tables.table id="user-directory" class="user-directory" :label="__('admin-users.title')" :filter-action="route('admin.users.index')"
            :reset-url="filled($filters['q'] ?? null) || isset($filters['role']) || isset($filters['status']) ? route('admin.users.index') : null"
            :paginator="$users" :page-sizes="\App\Http\Requests\Admin\UserDirectoryRequest::SIZES" :$query compact-filters compact-pager>
            <x-slot:search>
                <div class="grid gap-field">
                    <x-ui.label for="user-directory-search">{{ __('admin-users.search') }}</x-ui.label>
                    <div class="ds-search-control">
                        <x-ui.icon name="search" size="sm" />
                        <x-ui.input id="user-directory-search" name="q" type="search" maxlength="100" enterkeyhint="search"
                            :value="$filters['q'] ?? ''" :placeholder="__('admin-users.search_placeholder')" />
                    </div>
                </div>
            </x-slot:search>
            <x-slot:filters>
                <div class="grid gap-field">
                    <x-ui.label for="user-directory-status">{{ __('admin-users.status') }}</x-ui.label>
                    <x-ui.select id="user-directory-status" name="status">
                        <option value="">{{ __('admin-users.all_statuses') }}</option>
                        <option value="active" @selected(($filters['status'] ?? null) === 'active')>{{ __('admin-users.active') }}</option>
                        <option value="inactive" @selected(($filters['status'] ?? null) === 'inactive')>{{ __('admin-users.inactive') }}</option>
                    </x-ui.select>
                </div>
                <div class="grid gap-field">
                    <x-ui.label for="user-directory-role">{{ __('admin-users.role') }}</x-ui.label>
                    <x-ui.select id="user-directory-role" name="role">
                        <option value="">{{ __('admin-users.all_roles') }}</option>
                        @foreach (\App\Http\Requests\Admin\UserDirectoryRequest::ROLES as $roleName)
                            <option value="{{ $roleName }}" @selected(($filters['role'] ?? null) === $roleName)>{{ __('admin-users.roles.'.$roleName) }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
            </x-slot:filters>
            <x-slot:filterContext>
                <input type="hidden" name="sort" value="{{ $sort }}">
                <input type="hidden" name="dir" value="{{ $direction }}">
            </x-slot:filterContext>
            <x-slot:head>
                <tr>
                    <x-composite.tables.sort-header
                        :href="route('admin.users.index', [...$query, 'sort' => 'name', 'dir' => $sort === 'name' && $direction === 'asc' ? 'desc' : 'asc'])"
                        :direction="$sort === 'name' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none'">
                        {{ __('admin-users.identity') }}
                    </x-composite.tables.sort-header>
                    <th scope="col">{{ __('admin-users.status') }}</th>
                    <th scope="col">{{ __('admin-users.role') }}</th>
                    <x-composite.tables.sort-header
                        :href="route('admin.users.index', [...$query, 'sort' => 'last_login', 'dir' => $sort === 'last_login' && $direction === 'desc' ? 'asc' : 'desc'])"
                        :direction="$sort === 'last_login' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none'">
                        {{ __('admin-users.last_login') }}
                    </x-composite.tables.sort-header>
                </tr>
            </x-slot:head>
            @foreach ($users as $member)
                <tr>
                    <th scope="row">
                        <div class="grid gap-field">
                            <a class="ds-text-link font-semibold" href="{{ route('admin.users.show', ['user' => $member->uuid, ...$filters]) }}">{{ $member->name }}</a>
                            <x-ui.text size="sm" tone="muted" class="break-words">{{ $member->email }}</x-ui.text>
                        </div>
                    </th>
                    <td><x-ui.badge :variant="$member->is_active ? 'success' : 'outline'">{{ __($member->is_active ? 'admin-users.active' : 'admin-users.inactive') }}</x-ui.badge></td>
                    <td>@include('pages.admin.users.components.roles', ['member' => $member])</td>
                    <td>@include('pages.admin.users.components.last-login', ['member' => $member, 'timeZone' => $timeZone])</td>
                </tr>
            @endforeach
            @if ($users->isEmpty())
                <x-slot:empty>
                    <x-composite.state :title="__('admin-users.empty_title')" variant="filtered" presentation="centered">
                        <x-slot:icon><x-ui.icon name="users" /></x-slot:icon>
                        <x-ui.text tone="muted">{{ __('admin-users.empty_description') }}</x-ui.text>
                    </x-composite.state>
                </x-slot:empty>
            @endif
        </x-composite.tables.table>
    </x-composite.card>
</x-pages::workspace.components.admin-shell>
