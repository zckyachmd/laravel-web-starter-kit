<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Query\Builder;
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
        return $this->page($request);
    }

    public function confirm(Request $request): Response
    {
        $owner = $this->owner($request);
        $target = $this->target($request);
        if ($target !== null) {
            abort_unless($this->otherSessions($request, $owner)->where('id', $target)->exists(), 404);
        }

        return $this->page($request, confirming: true);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $owner = $this->owner($request);
        $request->validate(['confirmed' => ['accepted']]);
        $target = $this->target($request);

        $owner->getConnection()->transaction(function () use ($request, $owner, $target): void {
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
        }, 3);

        return to_route('account.security.sessions', status: 303)->with('account_sessions_updated', true);
    }

    private function page(Request $request, bool $confirming = false): Response
    {
        $owner = $this->owner($request);
        $current = $request->session()->getId();
        /** @var Paginator<int, object> $sessions */
        $sessions = $this->activeSessions($owner)
            ->orderByRaw('case when id = ? then 0 else 1 end', [$current])
            ->orderByDesc('last_activity')
            ->orderBy('id')
            ->simplePaginate(12, ['id', 'user_agent', 'last_activity']);

        $sessions->through(fn (object $row): array => [
            'device' => $this->deviceLabel((string) $row->user_agent),
            'active_at' => Carbon::createFromTimestamp((int) $row->last_activity)->diffForHumans(),
            'current' => $row->id === $current,
            'reference' => $row->id === $current ? null : Crypt::encryptString('account-session:'.$row->id),
        ]);

        return response()->view('pages.account.security.sessions', [
            'sessions' => $sessions,
            'hasOthers' => $this->otherSessions($request, $owner)->exists(),
            'confirming' => $confirming,
            'target' => $confirming ? $request->query('session') : null,
        ])->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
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
        $field = $request->isMethod('GET') ? 'session' : 'session_reference';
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
            $browser !== null && $platform !== null => __('account.sessions.device', ['browser' => $browser, 'platform' => $platform]),
            $browser !== null => $browser,
            $platform !== null => $platform,
            default => __('account.sessions.unknown'),
        };
    }
}
