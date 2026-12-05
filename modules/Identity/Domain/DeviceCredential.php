<?php

declare(strict_types=1);

namespace Modules\Identity\Domain;

use InvalidArgumentException;

final readonly class DeviceCredential
{
    private function __construct(public string $sha256, public string $serial, public int $validFrom, public int $expiresAt) {}

    public static function fromPem(string $pem, string $issuerPem, int $now): self
    {
        $certificate = openssl_x509_read($pem);
        $issuer = openssl_x509_read($issuerPem);
        if ($certificate === false || $issuer === false) {
            throw new InvalidArgumentException('Invalid device certificate or issuer.');
        }
        $key = openssl_pkey_get_public($issuer);
        $data = openssl_x509_parse($certificate);
        $ca = openssl_x509_parse($issuer);
        $digest = openssl_x509_fingerprint($certificate, 'sha256');
        if ($key === false || $data === false || $ca === false || $digest === false
            || openssl_x509_verify($certificate, $key) !== 1
            || ($data['issuer'] ?? null) !== ($ca['subject'] ?? null)
            || ($data['extensions']['basicConstraints'] ?? '') !== 'CA:FALSE'
            || ($data['extensions']['extendedKeyUsage'] ?? '') !== 'TLS Web Client Authentication'
            || ($data['extensions']['keyUsage'] ?? '') !== 'Digital Signature'
            || ! str_contains((string) ($ca['extensions']['basicConstraints'] ?? ''), 'CA:TRUE')
            || ! str_contains((string) ($ca['extensions']['keyUsage'] ?? ''), 'Certificate Sign')) {
            throw new InvalidArgumentException('Unacceptable device certificate.');
        }
        $serial = strtolower((string) ($data['serialNumberHex'] ?? ''));
        $from = (int) ($data['validFrom_time_t'] ?? 0);
        $until = (int) ($data['validTo_time_t'] ?? 0);
        if (! preg_match('/^[a-f0-9]{1,128}$/D', $serial) || ! preg_match('/^[a-f0-9]{64}$/D', $digest)
            || $from > $now || $until <= $now || $from < (int) ($ca['validFrom_time_t'] ?? 0)
            || $until > (int) ($ca['validTo_time_t'] ?? 0) || $until - $from > 366 * 86400) {
            throw new InvalidArgumentException('Device certificate validity or identity is invalid.');
        }

        return new self($digest, $serial, $from, $until);
    }
}
