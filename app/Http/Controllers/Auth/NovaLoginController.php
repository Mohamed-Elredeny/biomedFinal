<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Nova\Http\Controllers\LoginController;

/**
 * Nova's login, with a clear answer for a deactivated account.
 *
 * Access to Nova is decided by the `viewNova` gate, which returns
 * `$user->user_status` (see NovaServiceProvider::gate()). An INACTIVE user
 * therefore signs in successfully — right email, right password — and is only
 * rejected one step later by Nova's Authorize middleware with a bare
 * `abort(403)`. In the field that reads as "login is broken", when in fact the
 * account was simply never activated.
 *
 * So the check is pulled forward to the login attempt itself and reported as a
 * validation error on the email field. Nova's Login.vue renders `form.errors`
 * straight from this response (`Nova.form(...).post()`), which is why it has to
 * be thrown here: a flashed session error bag would never be displayed, since
 * that page never reads one.
 */
class NovaLoginController extends LoginController
{
    /**
     * Called by AuthenticatesUsers once the credentials have been accepted.
     */
    protected function authenticated(Request $request, $user)
    {
        if (! $user->user_status) {
            // Undo the half-open session — the credentials were valid, but the
            // account may not be used until an administrator enables it.
            $this->guard()->logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            throw ValidationException::withMessages([
                'email' => __('This account is not active. Please contact the system administrator to activate it.'),
            ]);
        }

        return parent::authenticated($request, $user);
    }
}
