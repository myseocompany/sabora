<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ResolveApiUser
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('api.login')) {
            return $next($request);
        }

        $userId = $request->header('X-User-Id');

        if (! $userId) {
            return response()->json(['message' => 'Header X-User-Id requerido.'], 401);
        }

        $user = User::query()->with('roles.permissions')->find($userId);

        if (! $user) {
            return response()->json(['message' => 'Usuario no encontrado.'], 401);
        }

        Auth::setUser($user);

        return $next($request);
    }
}
