<?php

declare(strict_types=1);

namespace Modules\Identity\Http;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Identity\Application\DeviceEnrollment;
use Modules\Identity\Application\DirectorDevices;
use Modules\Identity\Application\StaffAuthentication;
use Modules\Identity\Application\WorkspaceNavigation;

final readonly class ManagementController
{
    public function __construct(private StaffAuthentication $auth, private DirectorDevices $devices, private DeviceEnrollment $enrollment) {}

    private function fingerprint(Request $request): string
    {
        $fingerprint = VerifiedDevice::fingerprint($request);
        if ($fingerprint === null) {
            abort(403);
        }

        return $fingerprint;
    }

    private function token(Request $request): string
    {
        $token = $request->session()->get('scz.staff_token');

        return is_string($token) ? $token : '';
    }

    /** @param array<string, mixed> $data */
    private function page(string $view, array $data = []): Response
    {
        return response()->view($view, $data)->header('Cache-Control', 'no-store, private')
            ->header('Content-Security-Policy', "default-src 'none'; style-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    }

    public function deviceProof(Request $request): Response
    {
        $fp = $this->fingerprint($request);
        $path = 'C:/sunchigoz-runtime/scz34-device-enrollment/client.pem';
        abort_unless(is_file($path), 403);
        $pem = file_get_contents($path);
        $expected = is_string($pem) ? openssl_x509_fingerprint($pem, 'sha256') : false;
        abort_unless(is_string($expected) && hash_equals($expected, $fp), 403);

        return response('SCZ-MANAGEMENT-DEVICE-OK', 200)->header('Cache-Control', 'no-store');
    }

    public function loginForm(Request $request): Response
    {
        $fp = $this->fingerprint($request);
        abort_if($this->auth->device($fp, time()) === null, 403);

        return $this->page('identity.login');
    }

    public function login(Request $request): Response|RedirectResponse
    {
        $fp = $this->fingerprint($request);
        abort_if($this->auth->device($fp, time()) === null, 403);
        $username = $request->input('username');
        $password = $request->input('password');
        $code = $request->input('code');
        if (! is_string($username) || strlen($username) > 64 || ! is_string($password) || strlen($password) > 72
            || ! is_string($code) || strlen($code) !== 6) {
            return $this->page('identity.login', ['error' => 'Sign-in unsuccessful.']);
        }
        $token = $this->auth->login($fp, $username, $password, $code, time());
        if ($token === null) {
            return $this->page('identity.login', ['error' => 'Sign-in unsuccessful. Check your credentials or retry later.']);
        }
        $this->auth->logout($this->token($request), $fp, time());
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('scz.staff_token', $token);

        return redirect('/management/workspace');
    }

    public function workspace(Request $request, WorkspaceNavigation $navigation): Response|RedirectResponse
    {
        $fp = $this->fingerprint($request);
        $actor = $this->auth->touch($this->token($request), $fp, time());
        if ($actor === null) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/management/login');
        }

        $presentation = $navigation->build($actor, $fp, time());
        abort_if($presentation === null, 403);

        // Only this authenticated, non-secret page loads the compiled Vue entry.
        return $this->page('identity.workspace', ['actor' => $actor, 'presentation' => $presentation])
            ->header('Content-Security-Policy', "default-src 'none'; script-src 'self'; style-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    }

    public function devices(Request $request): Response
    {
        $rows = $this->devices->listing($this->token($request), $this->fingerprint($request), time());
        abort_if($rows === null, 403);

        return $this->page('identity.devices', ['devices' => $rows]);
    }

    public function deviceAction(Request $request, string $id, string $action): RedirectResponse
    {
        $fp = $this->fingerprint($request);
        $code = $request->input('code');
        abort_unless(ctype_digit($id) && strlen($id) <= 18 && is_string($code) && preg_match('/^[0-9]{6}$/D', $code), 403);
        abort_unless($this->devices->change($this->token($request), $fp, (int) $id, $action, $code, time()), 403);

        return redirect('/management/devices');
    }

    public function replaceDevice(Request $request): RedirectResponse
    {
        $fp = $this->fingerprint($request);
        $old = $request->input('old_device');
        $new = $request->input('new_device');
        $code = $request->input('code');
        abort_unless(is_string($old) && ctype_digit($old) && strlen($old) <= 18
            && is_string($new) && ctype_digit($new) && strlen($new) <= 18
            && is_string($code) && preg_match('/^[0-9]{6}$/D', $code)
            && $request->input('confirmed') === 'yes', 403);
        abort_unless($this->devices->replace($this->token($request), $fp, (int) $old, (int) $new, $code, time()), 403);

        return redirect('/management/devices');
    }

    public function invite(Request $request): Response
    {
        $fp = $this->fingerprint($request);
        $code = $request->input('code');
        if (! is_string($code) || ! preg_match('/^[0-9]{6}$/D', $code)) {
            abort(403);
        }
        $invite = $this->enrollment->issue($this->token($request), $fp, $code, time());
        if ($invite === null) {
            abort(403);
        }

        return $this->page('identity.invitation', ['invitation' => $invite]);
    }

    public function enrollmentForm(Request $request): Response
    {
        $fp = $this->fingerprint($request);

        return $this->page('identity.enroll', ['fingerprint' => $fp]);
    }

    public function enroll(Request $request): Response
    {
        $credential = VerifiedDevice::credential($request);
        $invite = $request->input('invitation');
        $name = $request->input('name');
        if ($credential === null || ! is_string($invite) || ! is_string($name)
            || ! $this->enrollment->submit($credential, $invite, $name, time())) {
            abort(403);
        }

        return $this->page('identity.enroll', ['submitted' => true, 'fingerprint' => $credential->sha256]);
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->auth->logout($this->token($request), $this->fingerprint($request), time());
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/management/login');
    }
}
