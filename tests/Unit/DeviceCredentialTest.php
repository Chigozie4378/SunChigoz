<?php

declare(strict_types=1);

namespace Tests\Unit;

use InvalidArgumentException;
use Modules\Identity\Domain\DeviceCredential;
use PHPUnit\Framework\TestCase;
use Tests\Support\DeviceCertificateFixture;

final class DeviceCredentialTest extends TestCase
{
    public function test_only_valid_client_certificate_is_accepted(): void
    {
        [$client, $ca] = DeviceCertificateFixture::pair();
        $data = openssl_x509_parse($client);
        self::assertIsArray($data);
        $credential = DeviceCredential::fromPem($client, $ca, (int) $data['validFrom_time_t']);
        self::assertSame(openssl_x509_fingerprint($client, 'sha256'), $credential->sha256);
        self::assertSame('0123456789abcdef', $credential->serial);
        foreach ([[$ca, $ca, $credential->validFrom], [$client, $client, $credential->validFrom], [$client, $ca, $credential->expiresAt], [$client, $ca, $credential->validFrom - 1]] as [$pem, $issuer, $now]) {
            try {
                DeviceCredential::fromPem($pem, $issuer, $now);
                self::fail('Invalid credential accepted.');
            } catch (InvalidArgumentException) {
                self::assertTrue(true);
            }
        }
    }
}
