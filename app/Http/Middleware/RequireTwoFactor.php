<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Super Admins and Admins can only reach their security page until two-factor login is set up.
 */
class RequireTwoFactor
{
    /** What is needed to set it up, change the language or leave. */
    private const array ALLOWED = [
        'security.edit', 'user-password.update', 'two-factor.*', 'password.confirm', 'password.confirm.store',
        'password.confirmation', 'logout', 'locale.update',
    ];

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->mustSetUpTwoFactor() && ! $request->routeIs(...self::ALLOWED)) {
            return to_route('security.edit', status: 303);
        }

        return $next($request);
    }
}
