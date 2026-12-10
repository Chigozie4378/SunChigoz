<?php

declare(strict_types=1);

namespace Modules\Identity\Http;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Identity\Application\BranchAdministration;
use Modules\Identity\Application\DeviceEnrollment;

final readonly class BranchController
{
    public function __construct(private BranchAdministration $branches, private DeviceEnrollment $enrollment) {}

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

    private function id(Request $request, string $name): int
    {
        $value = $this->input($request, $name);
        abort_unless(ctype_digit($value) && strlen($value) <= 18, 403);

        return (int) $value;
    }

    /** @param array<string, mixed> $data */
    private function page(string $view, array $data): Response
    {
        return response()->view($view, $data)->header('Cache-Control', 'no-store, private')
            ->header('Content-Security-Policy', "default-src 'none'; style-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    }

    public function listing(Request $request): Response
    {
        $rows = $this->branches->listing($this->token($request), $this->fp($request), time());
        abort_if($rows === null, 403);

        return $this->page('identity.branches', ['branches' => $rows]);
    }

    public function change(Request $request, string $action): RedirectResponse|Response
    {
        $fp = $this->fp($request);
        $token = $this->token($request);
        $otp = $this->input($request, 'code');
        $now = time();
        if ($action === 'invite') {
            $invite = $this->enrollment->issue($token, $fp, $otp, $now, $this->id($request, 'branch'));
            abort_if($invite === null, 403);

            return $this->page('identity.invitation', ['invitation' => $invite]);
        }
        $ok = match ($action) {
            'create' => $this->branches->createBranch($token, $fp, $this->input($request, 'branch_code'), $this->input($request, 'name'), $this->input($request, 'warehouse'), $otp, $now),
            'terminal' => $this->branches->createTerminal($token, $fp, $this->id($request, 'branch'), $this->input($request, 'terminal_code'), $this->input($request, 'name'), $otp, $now),
            'assign' => $this->branches->assignTerminal($token, $fp, $this->id($request, 'device'), $this->id($request, 'terminal'), $otp, $now),
            default => false,
        };
        abort_unless($ok, 403);

        return redirect('/management/branches');
    }
}
