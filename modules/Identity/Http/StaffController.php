<?php

declare(strict_types=1);

namespace Modules\Identity\Http;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Identity\Application\AccountSecurity;
use Modules\Identity\Application\StaffAdministration;
use Modules\Identity\Application\StaffAuthentication;
use Modules\Identity\Domain\Totp;

final readonly class StaffController
{
    public function __construct(private StaffAuthentication $auth, private StaffAdministration $staff, private AccountSecurity $security) {}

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
    private function page(string $view, array $data = []): Response
    {
        return response()->view($view, $data)->header('Cache-Control', 'no-store, private')
            ->header('Content-Security-Policy', "default-src 'none'; style-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    }

    public function listing(Request $request): Response
    {
        $rows = $this->staff->listing($this->token($request), $this->fp($request), time());
        abort_if($rows === null, 403);

        return $this->page('identity.staff', ['staff' => $rows, 'branchOptions' => $this->staff->branchOptions($this->token($request), $this->fp($request), time())]);
    }

    public function branchMembership(Request $request, string $id): RedirectResponse
    {
        $branch = $this->input($request, 'branch');
        abort_unless(ctype_digit($id) && strlen($id) <= 18 && ctype_digit($branch) && strlen($branch) <= 18, 403);
        abort_unless($this->staff->changeBranch($this->token($request), $this->fp($request), (int) $id, (int) $branch, $this->input($request, 'action'), $this->input($request, 'code'), time()), 403);

        return redirect('/management/staff');
    }

    public function create(Request $request): Response
    {
        $invite = $this->staff->create($this->token($request), $this->fp($request), $this->input($request, 'name'), $this->input($request, 'username'), $this->input($request, 'role'), $this->input($request, 'code'), time());
        abort_if($invite === null, 403);

        return $this->page('identity.staff-invite', ['invite' => $invite]);
    }

    public function action(Request $request, string $id, string $action): Response|RedirectResponse
    {
        abort_unless(ctype_digit($id) && strlen($id) <= 18, 403);
        abort_if($action === 'recover' && $this->input($request, 'confirmed') !== 'yes', 403);
        $result = $this->staff->change($this->token($request), $this->fp($request), (int) $id, $action, $this->input($request, 'code'), time());
        abort_if($result === null, 403);

        return $result === '' ? redirect('/management/staff') : $this->page('identity.staff-invite', ['invite' => $result]);
    }

    private function newSecret(Request $request, string $kind, string $binding): string
    {
        $secret = random_bytes(20);
        $request->session()->put('scz.setup.'.$kind, ['secret' => base64_encode($secret), 'binding' => $binding, 'expires' => time() + 600]);

        return Totp::base32($secret);
    }

    private function takeSecret(Request $request, string $kind, string $binding): string
    {
        $state = $request->session()->pull('scz.setup.'.$kind);
        if (! is_array($state) || ($state['binding'] ?? null) !== $binding || ($state['expires'] ?? 0) <= time() || ! is_string($state['secret'] ?? null)) {
            return '';
        }

        return base64_decode($state['secret'], true) ?: '';
    }

    public function activationForm(Request $request): Response
    {
        $fp = $this->fp($request);
        abort_if($this->auth->device($fp, time()) === null || $this->token($request) !== '', 403);

        return $this->page('identity.staff-activate', ['key' => $this->newSecret($request, 'activation', $fp)]);
    }

    public function activate(Request $request): RedirectResponse
    {
        $fp = $this->fp($request);
        abort_unless($this->token($request) === '', 403);
        $secret = $this->takeSecret($request, 'activation', $fp);
        $password = $this->input($request, 'password');
        abort_unless(hash_equals($password, $this->input($request, 'password_confirmation')) && $this->staff->activate($fp, $this->input($request, 'invite'), $password, $secret, $this->input($request, 'code'), time()), 403);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/management/login');
    }

    public function account(Request $request): Response
    {
        $fp = $this->fp($request);
        $token = $this->token($request);
        $actor = $this->auth->touch($token, $fp, time());
        abort_if($actor === null, 403);

        return $this->page('identity.account', ['key' => null, 'isDirector' => $actor->role_code === 'director']);
    }

    public function prepareMfa(Request $request): Response
    {
        $fp = $this->fp($request);
        $token = $this->token($request);
        $actor = $this->auth->touch($token, $fp, time());
        abort_if($actor === null, 403);

        return $this->page('identity.account', ['key' => $this->newSecret($request, 'rotation', hash('sha256', $token.$fp)), 'isDirector' => $actor->role_code === 'director']);
    }

    public function accountChange(Request $request, string $action): RedirectResponse
    {
        $fp = $this->fp($request);
        $token = $this->token($request);
        $new = $this->input($request, 'new_password');
        $secret = $action === 'mfa' ? $this->takeSecret($request, 'rotation', hash('sha256', $token.$fp)) : '';
        abort_unless(hash_equals($new, $this->input($request, 'new_password_confirmation')) && $this->security->change($token, $fp, $this->input($request, 'password'), $this->input($request, 'code'), $action, $new, $secret, $this->input($request, 'new_code'), time()), 403);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/management/login');
    }
}
