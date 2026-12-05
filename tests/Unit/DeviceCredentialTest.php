<?php

declare(strict_types=1);

namespace Tests\Unit;

use InvalidArgumentException;
use Modules\Identity\Domain\DeviceCredential;
use PHPUnit\Framework\TestCase;

final class DeviceCredentialTest extends TestCase
{
    public function test_only_valid_client_certificate_is_accepted(): void
    {
        // Synthetic public-only fixture certificates. Never trust this issuer at runtime.
        $client = <<<'CERT'
-----BEGIN CERTIFICATE-----
MIIDtDCCAhygAwIBAgIIASNFZ4mrze8wDQYJKoZIhvcNAQELBQAwJDEiMCAGA1UE
AwwZU3VuQ2hpZ296IExvY2FsIERldmljZSBDQTAeFw0yNjEyMDQwOTE0MzFaFw0y
NzEyMDQwOTE0MzFaMBkxFzAVBgNVBAMMDkZpeHR1cmUgRGV2aWNlMIIBIjANBgkq
hkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEAvSTGsee3iEPw8Q9fYk7htNdato/neX+1
tv49J+d+a3jCGFFdcwJS1duWKTJndcYtSc0QkbEQTBzp+81HgbOCMnbP/05xB/Vg
lq46o2yI9A2nVie/th2ln7pZ0UBIj0ons7TRWqBwrNaYGIo+L7VbUAZu6LNOWwjQ
pZyzajLpqRU4BSwWwVVfZeMNqkLS11Bf53QWVBYpHiPZ39VvXKwyUthk81clbmEt
RLrFq5jO5r2FBS/rfcEfRE0gQDXIb5bW0xifR/MocubJG4/ZJXl0irqSIu7b+vje
Siae0LslZeCxoIMLPMKPOVO6s3WDawIw6qL6Dxfs+VUy5yy4P5LCkwIDAQABo3Uw
czAMBgNVHRMBAf8EAjAAMA4GA1UdDwEB/wQEAwIHgDATBgNVHSUEDDAKBggrBgEF
BQcDAjAdBgNVHQ4EFgQUPgSpHKh0r0QxO93kf8eKYL42ZQMwHwYDVR0jBBgwFoAU
POFcPsuTL03m0kD3+GMXGrJBY+owDQYJKoZIhvcNAQELBQADggGBANneuF+yImmW
Bw/lLipjN7JLlkgrK8wqTyRQffL+bKUps3adRDAjzG7tOTHcHZBNqNJWB0i22lIR
485N7PjdzBG5yNF8kpMGXbGemEU6hQTRkN7hkd5vADprotFnhqXOzuSwTthn5vib
rcFKQATkNmhNX1sSWHjEi2MGtb/vfExpZ5NLDawF4EUoS/MZgUIfctk2jTCQ4zrq
81lj8dc2H5bIRwgyFrh4Mwogtw0VkftH/v4wruNW6KwXJAO1bl2Tv2U3jHThPhhz
8IdV01iLrixXEp4iDpkeEM131jGCXVJRlrbs6fIrYlea2e8Emu7JANz70gSn+Zap
xAlla4RnsbQFrKA62Nh6c/OlhF9yqZ7lvZoD1xkQUZh0IzB4J/12SxWUhpzFgYGH
kPaK4zgeXBGalWYvNN+TpKa8Y82+p/SEUcd6kwY+7V2AzmIDdeOOPYX+WDlM3OUh
7Sunv3Af8A8LSF4ok90rFWTsBwJz0jveAjsFPYtLpagXxK4vVp0yqg==
-----END CERTIFICATE-----
CERT;
        $ca = <<<'CERT'
-----BEGIN CERTIFICATE-----
MIIEGzCCAoOgAwIBAgIUc3MmBLYSwW73WpVwWFb9G4V1oTowDQYJKoZIhvcNAQEL
BQAwJDEiMCAGA1UEAwwZU3VuQ2hpZ296IExvY2FsIERldmljZSBDQTAeFw0yNjEy
MDQwOTE0MzFaFw0yODEyMDMwOTE0MzFaMCQxIjAgBgNVBAMMGVN1bkNoaWdveiBM
b2NhbCBEZXZpY2UgQ0EwggGiMA0GCSqGSIb3DQEBAQUAA4IBjwAwggGKAoIBgQDj
HLH24SMJ//s4SjjRQzZsN/JfSa8Djj/lF1TwgjLvGMw3NPjUVBxLS3/ss1/q1Pwc
IbeUTq8DIWWzuGHUl/ix8Pv6E4K6JxE3hLZ6ejfZvEmIPV7sZD3jBPV1oUCjqkRT
f4pn0FYPTvCIBGmMWCNZyjlxrU3WptGzQVDLmyTWh7hpYKL6cRW3lJnJwiQz0wM7
RgeB12pd+kiLbpNgKHRbRUtfCGzae6lCD54gZ8hSYa9JvgxWL8sdwRowYZpV+xr9
GELx6tfon4ebxrAOK+y1iQFJJqcV+wzOAdx5TQQ5phuiCULITP+GpzQngZinGMTo
j1Jg6HwFHaGepLd6xTMeVVbOxUmEo+jTCxq/Wjfwxy0ArpOl9La6Ev8F3wP3Z3RF
STykgKTwASE/q2S2TJAxqNJ3v1JV95A1YQC2tVGyqHNCWG7tOH0pucXMMeBPM8+4
n4DQUGmWpXg4L7QNaXup8oGO6IALsbdu1Ekkc6VVsz0kO5S1VY1Q03yAb8V8nK8C
AwEAAaNFMEMwEgYDVR0TAQH/BAgwBgEB/wIBADAOBgNVHQ8BAf8EBAMCAQYwHQYD
VR0OBBYEFDzhXD7Lky9N5tJA9/hjFxqyQWPqMA0GCSqGSIb3DQEBCwUAA4IBgQBF
QsS4lUfNGs5Xprp1zrLfy3YEddZmUW8jeTQUKBbpsWVw/MH7/jHDGbGhRKfPnQDe
bP5rIHQMYGRCq+4rSFi6BbAFcy6B7PExSyCXRV3z4LGqG/A6XqG9PPS8UiI2Ljn7
faYGd/4ULa02824ZWAaRxEzoSBW7OscWvIFAn2SufcNcRFUxZdTk8qJLToA6u1/X
nlTa7IhUZKLH9fpdiFxJiQgVCQ+5NQW2JQIhlTHvtnypSsv7ylJOSIHbbEYvtwRE
F1lAiAO3xEpJlH7ZxutOS1MdtsOPMwY3KGxTBJfF84A8vGdlGQrZaDlCiMXinQCI
HOqL4sOyDS4nUV3zpr3J3Ww+Ocy8kif/Ge1EIxNHjTbxkCwL4vDLhYL2qSx7Kmrs
bWUnryT7G3Ggx8DZ+z3u6t69DWOhHK6eXCz3D3we7PdEMOW0T/QOSDMIfgnzrI+y
B0uzc7y59Z5iMNTrK3MmOx+cjle5/k5/I+osKphSvA3S8zAzXRYF2jBmJSbeLV0=
-----END CERTIFICATE-----
CERT;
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
