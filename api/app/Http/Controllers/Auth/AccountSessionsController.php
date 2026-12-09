<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AccountSessionsController
{
    public function index(Request $request): Response
    {
        return $this->rendersReact() && $request->routeIs('account.security.sessions')
            ? response()->view('pages.workspace-react')
            : $this->page($request);
    }

    public function confirm(Request $request): Response
    {
        $this->confirmTarget($request);

        return $this->rendersReact()
            ? response()->view('pages.workspace-react')
            : $this->page($request, confirming: true);
    }

    private function rendersReact(): bool
    {
        return config('app.react_workspace') === true && config('app.react_security') === true;
    }

    public function json(Request $request): JsonResponse
    {
        if ($request->routeIs('api.v1.account.sessions.confirm')) {
            $this->confirmTarget($request);
        }

        $data = $this->listing($request);
        $sessions = $data['sessions'];

        return response()->json(['data' => [
            'current_device' => $data['currentDevice'],
            'has_others' => $data['hasOthers'],
            'sessions' => array_values($sessions->items()),
            'previous_page' => $sessions->previousPageUrl() === null ? null : $sessions->currentPage() - 1,
            'next_page' => $sessions->hasMorePages() ? $sessions->currentPage() + 1 : null,
        ]]);
    }

    public function destroy(Request $request): RedirectResponse|JsonResponse
    {
        $owner = $this->owner($request);
        $request->validate(['confirmed' => ['accepted']]);
        $target = $this->target($request);

        $removed = $owner->getConnection()->transaction(function () use ($request, $owner, $target): int {
            $account = $owner->lockCurrentCredentials();
            abort_unless($account instanceof User, 403);

            $query = $this->otherSessions($request, $account);
            if ($target !== null) {
                $query->where('id', $target);
            }

            $removed = $query->delete();
            abort_if($target !== null && $removed === 0, 404);

            if ($removed > 0) {
                // Old "remember me" cookies must not restore a signed-out session.
                // Rotate the shared cookie token without invalidating active sessions.
                $account->setRememberToken(Str::random(60));
                $account->save();
            }

            return $removed;
        }, 3);

        if ($request->routeIs('api.v1.account.sessions.destroy')) {
            return response()->json(['data' => ['removed' => $removed]]);
        }

        return to_route('account.security.sessions', status: 303)->with('account_sessions_removed', $removed);
    }

    private function page(Request $request, bool $confirming = false): Response
    {
        return response()->view('pages.account.security.sessions', [
            ...$this->listing($request),
            'confirming' => $confirming,
            'target' => $confirming ? $request->query('session') : null,
        ])->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }

    private function confirmTarget(Request $request): void
    {
        $owner = $this->owner($request);
        $target = $this->target($request);
        if ($target !== null) {
            abort_unless($this->otherSessions($request, $owner)->where('id', $target)->exists(), 404);
        }
    }

    /**
     * @return array{sessions: Paginator<int, array{device: string, active_at: string, reference: string}>, currentDevice: string, hasOthers: bool}
     */
    private function listing(Request $request): array
    {
        $owner = $this->owner($request);
        /** @var Paginator<int, object> $sessions */
        $sessions = $this->otherSessions($request, $owner)
            ->orderByDesc('last_activity')
            ->orderBy('id')
            ->simplePaginate(12, ['id', 'user_agent', 'last_activity']);

        $listing = $sessions->through(fn (object $row): array => [
            'device' => $this->deviceLabel((string) $row->user_agent),
            'active_at' => Carbon::createFromTimestamp((int) $row->last_activity)->diffForHumans(),
            'reference' => Crypt::encryptString('account-session:'.$row->id),
        ]);

        return [
            'sessions' => $listing,
            'currentDevice' => $this->deviceLabel((string) $request->userAgent()),
            'hasOthers' => $listing->isNotEmpty() || $this->otherSessions($request, $owner)->exists(),
        ];
    }

    private function activeSessions(User $owner): Builder
    {
        $connection = config('session.connection');
        $table = config('session.table');
        abort_unless(is_string($table) && $table !== '', 404);
        $lifetime = (int) config('session.lifetime', 120);

        return DB::connection(is_string($connection) ? $connection : null)->table($table)
            ->where('user_id', $owner->getKey())
            ->where('last_activity', '>=', now()->subMinutes($lifetime)->getTimestamp());
    }

    private function otherSessions(Request $request, User $owner): Builder
    {
        return $this->activeSessions($owner)->where('id', '<>', $request->session()->getId());
    }

    private function owner(Request $request): User
    {
        abort_unless(config('session.driver') === 'database', 404);
        $owner = $request->user();
        abort_unless($owner instanceof User, 403);

        return $owner;
    }

    private function target(Request $request): ?string
    {
        $field = $request->isMethodSafe() ? 'session' : 'session_reference';
        $reference = $request->input($field);
        if ($reference === null) {
            // Bulk operations require their own explicit scope instead of falling
            // back to bulk when an individual session reference is lost.
            abort_unless($request->input('scope') === 'others', 404);

            return null;
        }

        abort_unless(is_string($reference) && strlen($reference) <= 512, 404);
        try {
            $value = Crypt::decryptString($reference);
        } catch (DecryptException) {
            abort(404);
        }

        $prefix = 'account-session:';
        abort_unless(str_starts_with($value, $prefix), 404);
        $id = substr($value, strlen($prefix));
        abort_unless(ctype_alnum($id) && strlen($id) === 40, 404);

        return $id;
    }

    private function deviceLabel(string $agent): string
    {
        $browser = match (true) {
            preg_match('/\b(?:Edg|EdgA|EdgiOS|Edge)\//i', $agent) === 1 => 'Edge',
            preg_match('/\b(?:OPR|Opera)\//i', $agent) === 1 => 'Opera',
            str_contains($agent, 'SamsungBrowser/') => 'Samsung Internet',
            preg_match('/\b(?:Firefox|FxiOS)\//i', $agent) === 1 => 'Firefox',
            preg_match('/\b(?:Chrome|CriOS)\//i', $agent) === 1 => 'Chrome',
            str_contains($agent, 'Safari/') && str_contains($agent, 'Version/') => 'Safari',
            default => null,
        };
        $platform = match (true) {
            str_contains($agent, 'iPhone') => 'iPhone',
            str_contains($agent, 'iPad') => 'iPad',
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'CrOS') => 'ChromeOS',
            str_contains($agent, 'Macintosh') => 'macOS',
            str_contains($agent, 'Linux') => 'Linux',
            default => null,
        };

        return match (true) {
            $browser !== null && $platform !== null => __('account-security.sessions.device', ['browser' => $browser, 'platform' => $platform]),
            $browser !== null => $browser,
            $platform !== null => $platform,
            default => __('account-security.sessions.unknown'),
        };
    }
}
