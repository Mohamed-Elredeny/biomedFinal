<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Nova\Nova;

/**
 * Catches an account that is deactivated while its session is still live.
 *
 * The main guard against inactive accounts is at the login form — see
 * App\Http\Controllers\Auth\NovaLoginController, which reports it as a
 * validation error the user can read. This middleware covers the other half:
 * an admin flips a signed-in user to Inactive, and every subsequent request
 * would otherwise hit Nova's `viewNova` gate and return a bare 403 for as long
 * as the session lives.
 *
 * Here the session is ended instead and the user is returned to the login
 * screen, where their next attempt produces the explanatory message. (The
 * flashed error bag is for the plain-Blade report pages; Nova's own login page
 * never reads one — it renders errors straight from the login POST response.)
 *
 * Registered on the `web` group, which Nova's middleware stack includes — so it
 * covers Nova page loads, Nova's API calls and the custom report routes alike.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        // Only act on a logged-in, inactive account. Guests and active users
        // pass straight through, so the login screen itself never loops.
        if (! $user || $user->user_status) {
            return $next($request);
        }

        $message = __('This account is not active. Please contact the system administrator to activate it.');

        // Drop the half-open session — the credentials were valid, but the
        // account may not be used until an admin enables it.
        Auth::guard(config('nova.guard'))->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }

        return redirect()
            ->to(Nova::url('/login'))
            ->withErrors(['email' => $message]);
    }
}
