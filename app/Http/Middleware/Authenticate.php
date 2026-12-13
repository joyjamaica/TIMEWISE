<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Support\Facades\Auth;

class Authenticate extends Middleware
{
    public function handle($request, Closure $next, ...$guards)
    {
        $this->authenticate($request, $guards);

        foreach ($guards ?: [null] as $guard) {
            $user = Auth::guard($guard)->user();

            if ($user instanceof User && $user->trashed()) {
                if ($request->routeIs('logout')) {
                    return $next($request);
                }

                Auth::guard($guard)->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                $request->session()->put(User::PENDING_DELETION_SESSION_KEY, $user->getKey());

                return redirect()->route('account.recovery');
            }
        }

        return $next($request);
    }

    /**
     * Get the path the user should be redirected to when they are not authenticated.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return string|null
     */
    protected function redirectTo($request)
    {
        if (! $request->expectsJson()) {
            return route('login');
        }
    }
}
