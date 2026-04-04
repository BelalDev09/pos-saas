<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogActivity
{
    // Methods worth logging
    private const LOGGABLE_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (
            auth()->check()
            && in_array($request->method(), self::LOGGABLE_METHODS, true)
            && $response->isSuccessful()
        ) {
            $this->log($request, $response);
        }

        return $response;
    }

    private function log(Request $request, Response $response): void
    {
        ActivityLog::create([
            'tenant_id'   => auth()->user()->tenant_id,
            'user_id'     => auth()->id(),
            'action'      => $request->method(),
            'module'      => $this->resolveModule($request),
            'description' => $request->method() . ' ' . $request->path(),
            'ip_address'  => $request->ip(),
            'user_agent'  => $request->userAgent(),
            'created_at'  => now(),
        ]);
    }

    private function resolveModule(Request $request): string
    {
        $segments = explode('/', $request->path());
        return ucfirst($segments[1] ?? 'general');
    }
}
