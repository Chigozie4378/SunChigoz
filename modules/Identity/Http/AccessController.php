<?php

declare(strict_types=1);

namespace Modules\Identity\Http;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Identity\Application\AccessAdministration;

final readonly class AccessController
{
    public function __construct(private AccessAdministration $access) {}

    private function fp(Request $request): string
    {
        $fp = VerifiedDevice::fingerprint($request);
        if ($fp === null) {
            abort(403);
        }

        return $fp;
    }

    private function token(Request $request): string
    {
        $token = $request->session()->get('scz.staff_token');

        return is_string($token) ? $token : '';
    }

    private function input(Request $request, string $name): string
    {
        $value = $request->input($name);

        return is_string($value) && strlen($value) <= 512 ? $value : '';
    }

    /** @param array<string, mixed> $data */
    private function page(string $view, array $data): Response
    {
        return response()->view($view, $data)->header('Cache-Control', 'no-store, private')
            ->header('Content-Security-Policy', "default-src 'none'; style-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    }

    public function listing(Request $request): Response
    {
        $data = $this->access->listing($this->token($request), $this->fp($request), time());
        abort_if($data === null, 403);

        return $this->page('identity.access', $data);
    }

    public function change(Request $request, string $id, string $action): RedirectResponse
    {
        abort_unless(ctype_digit($id) && strlen($id) <= 18, 403);
        abort_unless($this->access->change($this->token($request), $this->fp($request), (int) $id, $action, $this->input($request, 'value'), $this->input($request, 'code'), time()), 403);

        return redirect('/management/access');
    }

    public function username(Request $request): RedirectResponse
    {
        $username = $this->input($request, 'username');
        abort_unless(hash_equals($username, $this->input($request, 'username_confirmation')) && $this->access->username($this->token($request), $this->fp($request), $this->input($request, 'password'), $username, $this->input($request, 'code'), time()), 403);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/management/login');
    }

    public function sessions(Request $request): Response
    {
        $rows = $this->access->sessions($this->token($request), $this->fp($request), time());
        abort_if($rows === null, 403);

        return $this->page('identity.sessions', ['sessions' => $rows]);
    }

    public function revokeSession(Request $request): RedirectResponse
    {
        abort_unless($this->access->revokeSession($this->token($request), $this->fp($request), $this->input($request, 'selector'), $this->input($request, 'code'), time()), 403);

        return redirect('/management/sessions');
    }
}
