<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Access\SyncAccessCatalog;
use App\Http\Requests\Admin\UserDirectoryRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UserDirectoryController
{
    public function index(UserDirectoryRequest $request): View|RedirectResponse
    {
        $filters = $request->filters();
        $search = $filters['q'] ?? '';
        $sort = $filters['sort'] ?? 'name';
        $direction = $filters['dir'] ?? ($sort === 'last_login' ? 'desc' : 'asc');
        $query = array_diff_key($filters, ['page' => true]);
        $listing = $this->users();

        if ($search !== '') {
            $pattern = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $listing->where(function (Builder $builder) use ($pattern): void {
                $builder->whereRaw("name like ? escape '!'", [$pattern])
                    ->orWhereRaw("username like ? escape '!'", [$pattern])
                    ->orWhereRaw("email like ? escape '!'", [$pattern]);
            });
        }

        if (isset($filters['status'])) {
            $listing->where('is_active', $filters['status'] === 'active');
        }

        if (isset($filters['role'])) {
            $listing->role($filters['role'], SyncAccessCatalog::GUARD);
        }

        if ($sort === 'last_login') {
            $listing->orderByRaw('last_login_at is null');
        }

        $users = $listing->orderBy($sort === 'last_login' ? 'last_login_at' : 'name', $direction)
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 10, page: $filters['page'] ?? 1)
            ->appends($query);

        if ($users->currentPage() > $users->lastPage()) {
            return to_route('admin.users.index', [...$query, 'page' => $users->lastPage()]);
        }

        return view('pages.admin.users.index', [
            'users' => $users,
            'filters' => $filters,
            'query' => $query,
            'sort' => $sort,
            'direction' => $direction,
            'timeZone' => $this->timeZone($request),
        ]);
    }

    public function show(UserDirectoryRequest $request, string $user): View
    {
        return view('pages.admin.users.show', [
            'member' => $this->users()->where('uuid', $user)->firstOrFail(),
            'query' => $request->filters(),
            'timeZone' => $this->timeZone($request),
        ]);
    }

    /** @return Builder<User> */
    private function users(): Builder
    {
        return User::query()
            ->select(['id', 'uuid', 'name', 'username', 'email', 'is_active', 'last_login_at'])
            ->with(['roles' => fn ($roles) => $roles->where('guard_name', SyncAccessCatalog::GUARD)->orderBy('name')]);
    }

    private function timeZone(UserDirectoryRequest $request): string
    {
        $actor = $request->user();

        return ($actor instanceof User ? $actor->preferences?->timezone : null) ?? (string) config('app.timezone', 'UTC');
    }
}
