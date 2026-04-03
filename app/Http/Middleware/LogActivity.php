<?php 

namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class LogActivity
{
    public function handle(Request $request, Closure $next)
    {
        // Logic to log the activity
        // For example, you might log the request details to a database or file

        return $next($request);
    }
}