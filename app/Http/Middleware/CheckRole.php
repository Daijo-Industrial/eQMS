<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (! auth()->check()) {
            return redirect('login');
        }

        $user = auth()->user();

        if ($user->isAdmin()) {
            return $next($request);
        }

        $hasRoleAttribute = ! empty($user->role) && in_array($user->role, $roles);
        $hasRoleRelation = method_exists($user, 'hasAnyRole') ? $user->hasAnyRole($roles) : false;

        if (! $hasRoleAttribute && ! $hasRoleRelation) {
            $message = config('app.debug')
                ? 'Unauthorized action. Required role: '.implode(', ', $roles)
                : 'This action is unauthorized.';
            abort(403, $message);
        }

        return $next($request);
    }
}
