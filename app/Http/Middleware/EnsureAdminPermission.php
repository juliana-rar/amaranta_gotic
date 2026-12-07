<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();
        if (! $user) abort(403);

        $any = ($permissions[0] ?? null) === 'any';
        if ($any) array_shift($permissions);
        $allowed = $any
            ? collect($permissions)->contains(fn ($permission) => $user->canAccess($permission))
            : collect($permissions)->every(fn ($permission) => $user->canAccess($permission));

        if ($allowed) return $next($request);
        if ($request->expectsJson()) abort(403);

        $route = $user->firstAccessibleAdminRoute();
        if ($route && $request->route()?->getName() !== $route) return redirect()->route($route)->withErrors(['access' => 'No tienes permiso para acceder a esa sección.']);

        abort(403, 'No tienes permiso para acceder a esta sección.');
    }
}
