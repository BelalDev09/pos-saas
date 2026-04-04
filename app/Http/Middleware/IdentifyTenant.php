<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IdentifyTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $host      = $request->getHost();
        $subdomain = explode('.', $host)[0];

        $tenant = Tenant::where('subdomain', $subdomain)
            ->where('is_active', true)
            ->first();

        if (!$tenant) {
            // For API, return JSON; for web, abort
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Tenant not found.'], 404);
            }
            abort(404, 'Tenant not found.');
        }

        // Make tenant available throughout the request lifecycle
        $request->attributes->set('tenant', $tenant);
        app()->instance('tenant', $tenant);
        view()->share('currentTenant', $tenant);

        return $next($request);
    }
}
