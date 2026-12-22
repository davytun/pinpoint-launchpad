<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\AdminActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class AdminActivityController extends Controller
{
    private const RANGES = ['1d' => 1, '7d' => 7, '30d' => 30];

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'member' => ['nullable', 'integer'],
            'area' => ['nullable', 'string', 'max:50'],
            'range' => ['nullable', 'in:1d,7d,30d,all'],
        ]);
        $range = $filters['range'] ?? '7d';
        $since = isset(self::RANGES[$range]) ? now()->subDays(self::RANGES[$range]) : null;

        $base = fn (): Builder => AuditLog::query()
            ->where('actor_type', User::class)
            ->where(function (Builder $q) {
                foreach (AdminActivity::FEED_PATTERNS as $pattern) {
                    $q->orWhere('event', 'like', $pattern);
                }
            })
            ->when($since, fn ($q) => $q->where('created_at', '>=', $since));

        $query = $base()
            ->when($filters['member'] ?? null, fn ($q, $id) => $q->where('actor_id', (string) $id))
            ->when($filters['area'] ?? null, function ($q, $area) {
                match ($area) {
                    'team' => $q->where(fn ($w) => $w->where('event', 'like', 'admin.team.%')->orWhere('event', 'like', 'admin.two_factor.%')),
                    default => $q->where('event', 'like', AdminActivity::STAFF_PREFIX.$area.($area === 'login' ? '' : '.%')),
                };
            });

        $logs = $query->latest()->latest('id')->paginate(30)->withQueryString();
        $actors = User::whereIn('id', $logs->getCollection()->pluck('actor_id')->unique())->pluck('name', 'id');

        $logs->setCollection($logs->getCollection()->map(fn (AuditLog $log) => [
            'id' => $log->id,
            'actor' => $actors[(int) $log->actor_id] ?? 'Removed member',
            'label' => AdminActivity::label($log->event),
            'area' => AdminActivity::area($log->event),
            'subject' => $log->metadata['subject'] ?? $log->metadata['target_email'] ?? null,
            'ip_address' => $log->ip_address,
            'time' => $log->created_at->format('d M Y, H:i'),
            'ago' => $log->created_at->diffForHumans(),
        ]));

        $summary = $base()
            ->where('event', 'not like', 'staff.login')
            ->selectRaw('actor_id, COUNT(*) as total, MAX(created_at) as last_at')
            ->groupBy('actor_id')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'member' => User::find((int) $row->actor_id)?->name ?? 'Removed member',
                'actions' => (int) $row->total,
                'last_active' => Carbon::parse($row->last_at)->diffForHumans(),
            ]);

        return Inertia::render('Admin/Activity/Index', [
            'logs' => $logs,
            'summary' => $summary,
            'members' => User::orderBy('name')->get(['id', 'name']),
            'areas' => ['login', 'assessments', 'pia-requests', 'self-scans', 'founders', 'blog', 'settings', 'team'],
            'filters' => ['member' => $filters['member'] ?? null, 'area' => $filters['area'] ?? null, 'range' => $range],
        ]);
    }
}
