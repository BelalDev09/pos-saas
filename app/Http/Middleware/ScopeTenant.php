<?php 

namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class ScopeTenant
{
    public function handle(Request $request, Closure $next)
    {
        // Logic to scope the request to the tenant
        // For example, you might set a tenant ID in the request or session

        return $next($request);
    }
}