<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ShowComingSoonInProduction
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('naqsha.coming_soon', false)) {
            return $next($request);
        }

        if ($this->shouldBypass($request)) {
            return $next($request);
        }

        return response()->view('storefront.coming-soon', [], 200);
    }

    protected function shouldBypass(Request $request): bool
    {
        $path = ltrim($request->path(), '/');

        foreach ([
            'admin',
            'livewire',
            'api',
            'up',
            'locale',
            'sitemap.xml',
            'robots.txt',
            'media',
            'storage',
            'analytics',
            'coming-soon',
            'privacy',
            'delete-account',
        ] as $allowed) {
            if ($path === $allowed || str_starts_with($path, $allowed.'/')) {
                return true;
            }
        }

        return false;
    }
}
