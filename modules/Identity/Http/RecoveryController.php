<?php

declare(strict_types=1);

namespace Modules\Identity\Http;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Identity\Application\DirectorRecovery;
use Modules\Identity\Application\StaffAuthentication;
use Modules\Identity\Domain\Totp;

final readonly class RecoveryController
{
    public function __construct(private StaffAuthentication $auth, private DirectorRecovery $recovery) {}

    private function fp(Request $request): string
    {
        $fp = VerifiedDevice::fingerprint($request);
        if ($fp === null || $this->auth->device($fp, time()) === null) {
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
            ->header('Content-Security-Policy', "default-src 'none'; style-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'")
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function issue(Request $request): Response
    {
        $recovery = $this->recovery->issue($this->token($request), $this->fp($request), $this->input($request, 'password'), $this->input($request, 'code'), time());
        abort_if($recovery === null, 403);

        return $this->page('identity.recovery-token', ['recovery' => $recovery]);
    }

    public function form(Request $request): Response|RedirectResponse
    {
        $fp = $this->fp($request);
        if ($this->auth->current($this->token($request), $fp, time()) !== null) {
            return redirect('/management/account');
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $secret = random_bytes(20);
        $request->session()->put('scz.recovery_setup', ['fp' => $fp, 'secret' => base64_encode($secret), 'expires' => time() + 600]);

        return $this->page('identity.recover-director', ['key' => Totp::base32($secret)]);
    }

    public function recover(Request $request): RedirectResponse
    {
        $fp = $this->fp($request);
        abort_unless($this->token($request) === '', 403);
        $state = $request->session()->pull('scz.recovery_setup');
        abort_unless(is_array($state) && ($state['fp'] ?? null) === $fp && ($state['expires'] ?? 0) > time() && is_string($state['secret'] ?? null), 403);
        $secret = base64_decode($state['secret'], true);
        abort_unless(is_string($secret) && $this->recovery->recover($fp, $this->input($request, 'username'), $this->input($request, 'password'), $this->input($request, 'recovery'), $secret, $this->input($request, 'code'), time()), 403);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/management/login');
    }

    public function passwordForm(Request $request): Response|RedirectResponse
    {
        $fp = $this->fp($request);
        if ($this->auth->current($this->token($request), $fp, time()) !== null) {
            return redirect('/management/account');
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->page('identity.recover-password', []);
    }

    public function passwordRecover(Request $request): RedirectResponse
    {
        $fp = $this->fp($request);
        abort_unless($this->token($request) === '', 403);
        $password = $this->input($request, 'new_password');
        abort_unless(hash_equals($password, $this->input($request, 'new_password_confirmation'))
            && $this->recovery->recoverPassword($fp, $this->input($request, 'username'), $this->input($request, 'recovery'), $password, $this->input($request, 'code'), time()), 403);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/management/login');
    }
}
