<?php

declare(strict_types=1);

namespace Modules\Identity\Http;

use Illuminate\Http\Request;
use InvalidArgumentException;
use Modules\Identity\Domain\DeviceCredential;

final class VerifiedDevice
{
    public static function credential(Request $request): ?DeviceCredential
    {
        // Deliberately never read X-SSL-* headers or HTTP_* CGI variables.
        // Actual Apache/FastCGI propagation is a separate activation gate.
        if ($request->getHost() !== 'inv.sunchigoz.test' || ! $request->isSecure()
            || $request->getPort() !== 8443 || $request->server('SSL_CLIENT_VERIFY') !== 'SUCCESS') {
            return null;
        }
        // Refuse actual sign-in/enrollment with a weaker session configuration.
        if (! app()->environment('local') || config('session.driver') !== 'file'
            || config('session.encrypt') !== true || config('session.expire_on_close') !== true
            || config('session.secure') !== true || config('session.http_only') !== true
            || config('session.domain') !== null || config('session.cookie') !== 'scz_management_session') {
            return null;
        }
        $pem = $request->server('SSL_CLIENT_CERT');
        $path = 'C:/sunchigoz-runtime/scz34-device-enrollment/device-ca.pem';
        if (! is_string($pem) || strlen($pem) > 16384 || ! is_file($path)) {
            return null;
        }
        $issuer = file_get_contents($path);
        if ($issuer === false) {
            return null;
        }
        try {
            return DeviceCredential::fromPem($pem, $issuer, time());
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    public static function fingerprint(Request $request): ?string
    {
        return self::credential($request)?->sha256;
    }
}
