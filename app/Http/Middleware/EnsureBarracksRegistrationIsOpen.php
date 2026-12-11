<?php

namespace App\Http\Middleware;

use App\Support\SiteSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Answer "not found" for every barracks page while the registration is switched off on the Settings page.
 */
class EnsureBarracksRegistrationIsOpen
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(SiteSettings::isOn(SiteSettings::BarracksRegistrationOpen), 404);

        return $next($request);
    }
}
