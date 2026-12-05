<?php

namespace App\Http\Middleware;

use App\Support\Locale;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * The Flutter app states its locale explicitly on every request. As on the web, the device's
 * `Accept-Language` is not consulted — Arabic is the default until English is asked for.
 */
class SetApiLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = collect([
            $request->query('locale'),
            $request->header('X-Naqsha-Locale'),
            config('app.locale'),
        ])->first(fn (?string $candidate) => Locale::isSupported($candidate));

        App::setLocale($locale ?? 'ar');

        return $next($request);
    }
}
