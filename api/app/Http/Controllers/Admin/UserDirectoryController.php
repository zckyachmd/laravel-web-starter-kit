<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Access\SyncAccessCatalog;
use App\Http\Requests\Admin\UserDirectoryRequest;
use App\Http\Requests\Admin\UsersPilotRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class UserDirectoryController
{
    public function reactIndex(): View
    {
        return view('pages.workspace-react');
    }

    public function reactDetail(string $user): View
    {
        abort_unless(User::query()->where('uuid', $user)->exists(), 404);

        return view('pages.workspace-react');
    }

    public function index(UserDirectoryRequest $request): View|RedirectResponse
    {
        $filters = $request->filters();
        $sort = $filters['sort'] ?? 'name';
        $direction = $filters['dir'] ?? ($sort === 'last_login' ? 'desc' : 'asc');
        $query = array_diff_key($filters, ['page' => true]);

        $users = $this->listing($filters, $sort, $direction)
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

    public function json(UsersPilotRequest $request): JsonResponse
    {
        $filters = $request->filters();
        $sort = $filters['sort'] ?? 'name';
        $direction = $filters['dir'] ?? ($sort === 'last_login' ? 'desc' : 'asc');
        $perPage = $filters['per_page'] ?? 10;
        $listing = $this->listing($filters, $sort, $direction);
        $total = $listing->toBase()->getCountForPagination();
        $lastPage = min(UserDirectoryRequest::MAX_PAGE, max(1, (int) ceil($total / $perPage)));
        $page = min($filters['page'] ?? 1, $lastPage);

        return response()->json([
            'data' => $total === 0 ? [] : $listing->forPage($page, $perPage)->get()->map(fn (User $user): array => $this->directoryRow($user)),
            'pagination' => ['page' => $page, 'per_page' => $perPage, 'last_page' => $lastPage, 'total' => $total],
            'query' => (object) array_diff_key($filters, ['page' => true]),
        ]);
    }

    public function jsonDetail(string $user): JsonResponse
    {
        $member = $this->users()->where('uuid', $user)->firstOrFail();

        return response()->json(['data' => [
            ...$this->directoryRow($member),
            'username' => $member->username === '' ? null : $member->username,
        ]]);
    }

    /** @return array{uuid: string, name: string, email: string, is_active: bool, roles: list<string>, last_login_at: ?string} */
    private function directoryRow(User $user): array
    {
        return [
            'uuid' => $user->uuid,
            'name' => $user->name,
            'email' => $user->email,
            'is_active' => $user->is_active,
            'roles' => $user->roles->pluck('name')->values()->all(),
            'last_login_at' => $user->last_login_at === null
                ? null
                : Carbon::parse($user->last_login_at)->utc()->format('Y-m-d\TH:i:s\Z'),
        ];
    }

    public function show(UserDirectoryRequest $request, string $user): View
    {
        return view('pages.admin.users.show', [
            'member' => $this->users()->where('uuid', $user)->firstOrFail(),
            'query' => $request->filters(),
            'timeZone' => $this->timeZone($request),
        ]);
    }

    /**
     * @param  array{q?: string, status?: string, role?: string}  $filters
     * @return Builder<User>
     */
    private function listing(array $filters, string $sort, string $direction): Builder
    {
        $search = $filters['q'] ?? '';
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

        return $listing->orderBy($sort === 'last_login' ? 'last_login_at' : 'name', $direction)->orderBy('id');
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
