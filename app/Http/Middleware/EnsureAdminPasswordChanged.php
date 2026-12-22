<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminPasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();

        if ($user && $user->must_change_password
            && ! $request->routeIs('admin.password.*', 'logout')) {
            return redirect()->route('admin.password.edit');
        }

        return $next($request);
    }
}
