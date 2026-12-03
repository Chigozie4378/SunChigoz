<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SelectLocalEntry
{
    public function handle(Request $request, Closure $next): Response
    {
        $entry = match ($request->getHost()) {
            'sunchigoz.test' => 'storefront',
            'inv.sunchigoz.test' => 'management',
            default => abort(403),
        };
        abort_unless($request->isSecure() && $request->getPort() === 8443, 403);
        abort_unless((PHP_SAPI === 'cli' && app()->environment('testing')) || (app()->environment('local') && $request->ip() === '127.0.0.1'
            && PHP_SAPI === 'cgi-fcgi' && PHP_VERSION === '8.5.13'
            && strcasecmp(str_replace('\\', '/', (string) php_ini_loaded_file()), 'C:/sunchigoz-runtime/php85/php.ini') === 0), 403);
        config([
            'session.cookie' => 'scz_'.$entry.'_session',
            'session.domain' => null,
            'session.secure' => true,
            'session.http_only' => true,
            'session.same_site' => 'lax',
        ]);
        $response = $next($request);
        $response->headers->set('X-SCZ-Entry', $entry);

        return $response;
    }
}
