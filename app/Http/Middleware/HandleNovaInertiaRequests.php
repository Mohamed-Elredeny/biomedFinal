<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Laravel\Nova\Http\Middleware\HandleInertiaRequests;

/**
 * Skips Nova's online licence re-verification.
 *
 * Nova verifies its licence by POSTing to nova.laravel.com from inside the
 * request cycle (see Laravel\Nova\Nova::checkLicenseValidity, called from the
 * parent's share()). This server has no outbound internet access, so that call
 * stalls until Guzzle's 10s connect_timeout elapses before Nova renders
 * anything — once an hour, whenever the cached result expires. The user who
 * happens to hit that window waits out the full timeout.
 *
 * The licence itself is valid and configured in NOVA_LICENSE_KEY; only the
 * online re-check is skipped. That check is advisory — it drives an
 * "unlicensed" banner in the UI and gates no functionality.
 *
 * Set NOVA_VERIFY_LICENSE=true to restore the original behaviour if this host
 * is ever given outbound access.
 */
class HandleNovaInertiaRequests extends HandleInertiaRequests
{
    /**
     * Defines the props that are shared by default.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function share(Request $request)
    {
        if (config('nova.verify_license_online', false)) {
            return parent::share($request);
        }

        // The parent puts a *closure* under 'validLicense' that Inertia only
        // evaluates when it serialises the response. Overwriting the key here
        // replaces that closure, so the outbound request is never made.
        return array_merge(parent::share($request), [
            'validLicense' => true,
        ]);
    }
}
