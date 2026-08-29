<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class TechnicianMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (!$user || $user->user_type !== 'technician') {
            return response()->json(['message' => 'غير مصرح: هذا المسار مخصص للفنيين فقط'], 403);
        }
        return $next($request);
    }
}