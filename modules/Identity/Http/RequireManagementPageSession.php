<?php

declare(strict_types=1);

namespace Modules\Identity\Http;

use Closure;
use Illuminate\Http\Request;
use Modules\Identity\Application\StaffAuthentication;
use Modules\Identity\Application\WorkspaceNavigation;
use Modules\Identity\Domain\ManagementPageStatus;
use Symfony\Component\HttpFoundation\Response;

final readonly class RequireManagementPageSession
{
    public function __construct(private StaffAuthentication $auth, private WorkspaceNavigation $navigation) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->session()->get('scz.staff_token');
        $fp = VerifiedDevice::fingerprint($request);
        $now = time();
        $status = $this->auth->pageStatus($fp, is_string($token) ? $token : '', $now);
        if ($status === ManagementPageStatus::DeviceDenied) {
            abort(403);
        }
        if ($status === ManagementPageStatus::SignInRequired) {
            // This middleware is only attached to protected GET pages. Never replay POSTs.
            if ($request->expectsJson() || ! in_array($request->method(), ['GET', 'HEAD'], true)) {
                abort(403);
            }
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/management/login')->with('scz.sign_in_required', true)
                ->header('Cache-Control', 'no-store, private');
        }

        // Do not touch last_seen here; the action's own authorization must succeed first.
        $actor = $fp !== null && is_string($token) ? $this->auth->current($token, $fp, $now) : null;
        $presentation = $actor !== null ? $this->navigation->build($actor, $fp, $now) : null;
        if ($presentation !== null) {
            $request->attributes->set('scz.shell', ['name' => $actor->name, 'role' => $actor->role_code, 'branch' => $presentation['branch'], 'branch_id' => $presentation['branch_id'], 'links' => $presentation['links']]);
        }
        $response = $next($request);
        if ($presentation !== null && $response->getStatusCode() === 200 && str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')) {
            $media = match (true) {
                $request->is('management/gallery') => " img-src 'self' blob:; media-src 'self'; connect-src 'self';",
                $request->is('management/catalogue') => " img-src 'self'; media-src 'self'; connect-src 'self';",
                $request->is('management/purchases') => " connect-src 'self';",
                default => '',
            };
            $response->headers->set('Content-Security-Policy', "default-src 'none'; script-src 'self'; style-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none';".$media);
        }

        return $response;
    }
}
