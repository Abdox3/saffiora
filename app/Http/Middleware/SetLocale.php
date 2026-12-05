<?php

namespace App\Http\Middleware;

use App\Support\Locale;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Arabic is the default for everyone. `Accept-Language` is deliberately not consulted: most
 * devices in the target market report an English OS locale, which would hand an Arabic-first
 * storefront to English speakers by accident. English is served only when asked for.
 *
 * Resolution order: explicit session choice → signed-in user preference → configured default.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = collect([
            $request->session()->get(Locale::SESSION_KEY),
            $request->user()?->locale,
            config('app.locale'),
        ])->first(fn (?string $candidate) => Locale::isSupported($candidate));

        App::setLocale($locale ?? 'ar');

        return $next($request);
    }
}
