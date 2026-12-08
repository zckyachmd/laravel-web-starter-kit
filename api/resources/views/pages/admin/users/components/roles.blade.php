<div class="flex flex-wrap gap-field">
    @forelse ($member->roles as $role)
        <x-ui.badge variant="outline">{{ in_array($role->name, \App\Http\Requests\Admin\UserDirectoryRequest::ROLES, true) ? __('admin-users.roles.'.$role->name) : $role->name }}</x-ui.badge>
    @empty
        <x-ui.text tone="muted" size="sm">{{ __('admin-users.no_role') }}</x-ui.text>
    @endforelse
</div>
