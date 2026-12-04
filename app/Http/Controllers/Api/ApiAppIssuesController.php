<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppClientIssue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ApiAppIssuesController extends Controller
{
    private const APPS = ['users', 'admin', 'edulynk', 'combined'];

    /**
     * POST /api/app-issues — mobile crash / client issue ingest.
     * Auth is optional (login-screen crashes may be anonymous).
     *
     * Kept deliberately cheap: short payloads, IP throttle (route), and
     * short-window dedupe so a crash loop cannot flood the DB.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'app' => 'nullable|string|in:'.implode(',', self::APPS),
            'platform' => 'nullable|string|max:32',
            'app_version' => 'nullable|string|max:64',
            'role' => 'nullable|string|max:64',
            'message' => 'required|string|max:500',
            'stack' => 'nullable|string|max:8000',
            'component_stack' => 'nullable|string|max:6000',
            'extra' => 'nullable|array',
        ]);

        $user = $request->user();
        if (! $user && $request->bearerToken()) {
            $access = \Laravel\Sanctum\PersonalAccessToken::findToken($request->bearerToken());
            $user = $access?->tokenable instanceof \App\Models\User ? $access->tokenable : null;
        }

        $app = $data['app'] ?? 'users';
        if ($app === 'combined') {
            $app = 'edulynk';
        }

        $message = mb_substr($data['message'], 0, 500);
        $stack = isset($data['stack']) ? mb_substr($data['stack'], 0, 8000) : null;
        $componentStack = isset($data['component_stack']) ? mb_substr($data['component_stack'], 0, 6000) : null;

        // Dedupe identical crashes for ~10 minutes (per user or IP).
        // Fail open if cache is unavailable — still record the issue.
        $dedupeSeed = implode('|', [
            $app,
            $message,
            mb_substr((string) $stack, 0, 240),
            (string) ($user?->id ?? $request->ip() ?? 'anon'),
        ]);
        $dedupeKey = 'app_issue_dedupe:'.hash('sha1', $dedupeSeed);
        try {
            if (! Cache::add($dedupeKey, 1, now()->addMinutes(10))) {
                return response()->json([
                    'success' => true,
                    'message' => 'Duplicate suppressed.',
                    'data' => ['id' => null, 'deduped' => true],
                ]);
            }
        } catch (\Throwable) {
            // ignore cache failures
        }

        $extra = $data['extra'] ?? null;
        if (is_array($extra) && count($extra) > 20) {
            $extra = array_slice($extra, 0, 20, true);
        }

        $issue = AppClientIssue::create([
            'user_id' => $user?->id,
            'app' => $app,
            'platform' => $data['platform'] ?? null,
            'app_version' => $data['app_version'] ?? null,
            'role' => $data['role'] ?? ($user?->getRoleNames()->first()),
            'message' => $message,
            'stack' => $stack,
            'component_stack' => $componentStack,
            'extra' => $extra,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Issue recorded.',
            'data' => ['id' => $issue->id],
        ], 201);
    }

    /**
     * GET /api/admin/app-issues
     */
    public function index(Request $request)
    {
        $user = $request->user();
        if (! $user || ! $user->hasAnyRole(['Super Admin', 'Admin', 'Secretary'])) {
            abort(403, 'You do not have permission to view app issues.');
        }

        $perPage = min(100, max(10, (int) $request->input('per_page', 40)));
        $app = $request->input('app');

        $query = AppClientIssue::query()->with('user:id,name,email')->orderByDesc('id');
        if (in_array($app, ['users', 'admin', 'edulynk'], true)) {
            $query->where('app', $app);
        } elseif ($app === 'combined') {
            $query->whereIn('app', ['edulynk', 'combined']);
        }

        $paginated = $query->paginate($perPage);
        $items = collect($paginated->items())->map(fn (AppClientIssue $i) => [
            'id' => $i->id,
            'user_id' => $i->user_id,
            'user_name' => $i->user?->name,
            'user_email' => $i->user?->email,
            'app' => $i->app,
            'platform' => $i->platform,
            'app_version' => $i->app_version,
            'role' => $i->role,
            'message' => $i->message,
            'stack' => $i->stack,
            'component_stack' => $i->component_stack,
            'extra' => $i->extra,
            'created_at' => $i->created_at?->toIso8601String(),
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'items' => $items,
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ],
        ]);
    }
}
