<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        if (!Auth::check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthorized'], 401);
            }
            return redirect()->route('admin.login')->with('error', 'Please sign in as Admin or Staff.');
        }

        $user = Auth::user();
        if (!$user->canAccessAdminPanel()) {
            Auth::logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthorized'], 401);
            }
            return redirect()->route('admin.login')->with('error', 'Your account is inactive or lacks Admin/Staff access.');
        }

        foreach ($permissions as $permission) {
            if (!$user->hasPermission($permission)) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'You do not have permission for this action.'], 403);
                }
                abort(403, 'You do not have permission to access this section or perform this action.');
            }
        }

        return $next($request);
    }
}
