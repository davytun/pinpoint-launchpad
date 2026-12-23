<?php

namespace App\Http\Middleware;

use App\Support\AdminActivity;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records every successful state-changing staff request (and sensitive reads
 * such as document downloads) in the audit log. Request bodies are never stored.
 */
class LogAdminActivity
{
    /** Read-only routes worth recording. */
    private const SENSITIVE_GETS = ['*.download', '*.preview', 'admin.revenue'];

    /** Routes that write their own, richer audit entry (or are only noise). */
    private const IGNORED = ['admin.notifications.*', 'admin.messages.poll', 'admin.users.*'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            $this->log($request, $response);
        } catch (\Throwable $e) {
            Log::warning('Admin activity logging failed', ['error' => $e->getMessage()]);
        }

        return $response;
    }

    private function log(Request $request, Response $response): void
    {
        $user = $request->user();
        $route = $request->route();
        $name = $route?->getName();

        if (! $user?->canOperateAdmin() || ! $name || $request->routeIs(...self::IGNORED)) {
            return;
        }

        $isWrite = ! $request->isMethodSafe();

        if (! $isWrite && ! $request->routeIs(...self::SENSITIVE_GETS)) {
            return;
        }

        if ($response->getStatusCode() >= 400 || ($isWrite && $this->hasValidationErrors($request))) {
            return;
        }

        $subject = collect($route->parameters())->first(fn ($p) => $p instanceof Model);
        $params = collect($route->parameters())
            ->map(fn ($p) => $p instanceof Model ? $p->getKey() : $p)
            ->filter(fn ($p) => is_scalar($p))
            ->all();

        AdminActivity::record(
            $request,
            AdminActivity::STAFF_PREFIX.preg_replace('/^admin\.(founder\.|investors\.)?/', '', $name),
            $subject,
            ['route' => $name, 'method' => $request->method(), 'params' => $params],
        );
    }

    private function hasValidationErrors(Request $request): bool
    {
        $errors = $request->hasSession() ? $request->session()->get('errors') : null;

        return $errors && $errors->any();
    }
}
