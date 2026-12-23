<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\AdminActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AdminActivityController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'member' => ['nullable', 'integer'],
            'area' => ['nullable', 'string', 'max:50'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $logs = $this->feed()
            ->when($filters['member'] ?? null, fn ($q, $id) => $q->where('actor_id', (string) $id))
            ->when($filters['area'] ?? null, function ($q, $area) {
                match ($area) {
                    'team' => $q->where(fn ($w) => $w->where('event', 'like', 'admin.team.%')->orWhere('event', 'like', 'admin.two_factor.%')),
                    'login' => $q->where('event', 'staff.login'),
                    default => $q->where('event', 'like', AdminActivity::STAFF_PREFIX.$area.'.%'),
                };
            })
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->where('created_at', '>=', Carbon::parse($d)->startOfDay()))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->where('created_at', '<=', Carbon::parse($d)->endOfDay()))
            ->when($filters['q'] ?? null, fn ($q, $term) => $this->search($q, $term))
            ->latest()->latest('id')->paginate(25)->withQueryString();

        $actors = User::whereIn('id', $logs->getCollection()->pluck('actor_id')->unique())->get(['id', 'name', 'email'])->keyBy('id');

        $logs->setCollection($logs->getCollection()->map(function (AuditLog $log) use ($actors) {
            $actor = $actors[(int) $log->actor_id] ?? null;

            return [
                'id' => $log->id,
                'actor' => $actor?->name ?? 'Removed member',
                'actor_email' => $actor?->email,
                'label' => AdminActivity::label($log->event),
                'area' => AdminActivity::area($log->event),
                'subject' => $log->metadata['subject'] ?? $log->metadata['target_email'] ?? null,
                'route' => $log->metadata['route'] ?? $log->event,
                'method' => $log->metadata['method'] ?? null,
                'ip_address' => $log->ip_address,
                'user_agent' => $log->user_agent,
                'date' => $log->created_at->format('M j, Y'),
                'clock' => $log->created_at->format('g:i A'),
                'ago' => $log->created_at->diffForHumans(),
                'sensitive' => $this->isSensitive($log->event),
            ];
        }));

        return Inertia::render('Admin/Activity/Index', [
            'logs' => $logs,
            'kpis' => [
                'total' => $this->feed()->count(),
                'today' => $this->feed()->where('created_at', '>=', now()->startOfDay())->count(),
                'week' => $this->feed()->where('created_at', '>=', now()->subDays(7))->count(),
                'sensitive_week' => $this->feed()->where('created_at', '>=', now()->subDays(7))
                    ->where(function (Builder $q) {
                        foreach (AdminActivity::SENSITIVE_PATTERNS as $pattern) {
                            $q->orWhere('event', 'like', $pattern);
                        }
                    })->count(),
            ],
            'members' => User::orderBy('name')->get(['id', 'name']),
            'areas' => collect(AdminActivity::AREAS)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values(),
            'filters' => [
                'q' => $filters['q'] ?? '',
                'member' => $filters['member'] ?? null,
                'area' => $filters['area'] ?? null,
                'from' => $filters['from'] ?? '',
                'to' => $filters['to'] ?? '',
            ],
        ]);
    }

    /** Every staff event shown in the feed. */
    private function feed(): Builder
    {
        return AuditLog::query()
            ->where('actor_type', User::class)
            ->where('event', 'not like', 'staff.users.%') // older duplicates of admin.team.* entries
            ->where(function (Builder $q) {
                foreach (AdminActivity::FEED_PATTERNS as $pattern) {
                    $q->orWhere('event', 'like', $pattern);
                }
            });
    }

    /** Matches the member, their email, the regarding text, the event name or the IP address. */
    private function search(Builder $query, string $term): Builder
    {
        $like = '%'.addcslashes($term, '%_\\').'%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('ip_address', 'like', $like)
                ->orWhere('event', 'like', $like)
                ->orWhere('metadata', 'like', $like)
                ->orWhereIn('actor_id', User::where('name', 'like', $like)->orWhere('email', 'like', $like)->pluck('id')->map(fn ($id) => (string) $id));
        });
    }

    private function isSensitive(string $event): bool
    {
        foreach (AdminActivity::SENSITIVE_PATTERNS as $pattern) {
            if (Str::is($pattern, $event)) {
                return true;
            }
        }

        return false;
    }
}
