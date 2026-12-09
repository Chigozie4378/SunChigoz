<?php

declare(strict_types=1);

namespace Modules\Identity\Http;

use Closure;
use Illuminate\Http\Request;
use Modules\Identity\Application\StaffAuthentication;
use Modules\Identity\Domain\ManagementPageStatus;
use Symfony\Component\HttpFoundation\Response;

final readonly class RequireManagementPageSession
{
    public function __construct(private StaffAuthentication $auth) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->session()->get('scz.staff_token');
        $status = $this->auth->pageStatus(VerifiedDevice::fingerprint($request), is_string($token) ? $token : '', time());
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
        return $next($request);
    }
}
