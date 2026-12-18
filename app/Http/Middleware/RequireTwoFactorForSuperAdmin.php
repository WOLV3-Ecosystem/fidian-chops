<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** A Super Admin cannot use the admin area until two-step sign-in is switched on. */
class RequireTwoFactorForSuperAdmin
{
    private const ALLOWED = ['admin.security', 'admin.security.*', 'admin.logout', 'admin.password', 'admin.password.update'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->isSuperAdmin() && ! $user->hasTwoFactor() && ! $request->routeIs(...self::ALLOWED)) {
            return redirect()->route('admin.security')->with('status', 'Super Admin accounts must switch on two-step sign-in before continuing.');
        }

        return $next($request);
    }
}
