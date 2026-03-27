<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        // STEP 4A: Add logging for debugging
        Log::info('=== ROLEMIDDLEWARE DEBUG ===', [
            'url' => $request->fullUrl(),
            'method' => $request->method(),
            'user_authenticated' => $request->user() ? true : false,
            'user_id' => $request->user() ? $request->user()->id : null,
            'user_role' => $request->user() ? $request->user()->role : null,
            'required_roles' => $roles,
            'middleware_applied' => true
        ]);

        // Check if user is authenticated using request->user()
        if (!$request->user()) {
            Log::warning('User not authenticated, redirecting to login');
            return redirect()->route('login');
        }

        $userRole = $request->user()->role;
        
        Log::info('User role check in middleware', [
            'user_role' => $userRole,
            'required_roles' => $roles,
            'role_allowed' => in_array($userRole, $roles)
        ]);
        
        // Check if user role is in allowed roles
        if (in_array($userRole, $roles)) {
            Log::info('User role ALLOWED, proceeding to next middleware/controller');
            return $next($request);
        }

        // If not authorized, log and abort
        Log::error('User role NOT ALLOWED', [
            'user_role' => $userRole,
            'required_roles' => $roles,
            'aborting_with_403' => true
        ]);
        
        abort(403, 'Anda tidak memiliki akses ke halaman ini');
    }
}