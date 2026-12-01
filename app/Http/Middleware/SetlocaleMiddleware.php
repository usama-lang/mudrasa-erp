<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetlocaleMiddleware
{
    /**
     * Apply the application locale.
     *
     * Only a Superadmin may override the configured locale through the
     * session-based language switcher; everyone else always gets the
     * configured default (Urdu for this installation).
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = config('app.locale');

        $user = $request->user();
        if ($user && method_exists($user, 'isSuperadmin') && $user->isSuperadmin() && session()->has('locale')) {
            $locale = session('locale');
        }

        App::setLocale($locale);

        return $next($request);
    }
}
