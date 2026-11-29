<?php

namespace App\Http\Middleware;

use App\Support\ActivityLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! ($user?->role === 'admin' && $user?->is_active)) {
            ActivityLog::record('admin.denied', $user?->id, ['path' => $request->path(), 'method' => $request->method()]);
            abort(403, 'Accès administrateur requis.');
        }

        return $next($request);
    }
}
