<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, $role)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'message' => 'No autenticado'
            ], 401);
        }

        if ($user->role !== $role) {
            return response()->json([
                'message' => 'No tienes permiso para esta acción'
            ], 403);
        }

        return $next($request);
    }
}