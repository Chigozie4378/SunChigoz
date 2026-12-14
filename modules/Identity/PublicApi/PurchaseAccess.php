<?php

declare(strict_types=1);

namespace Modules\Identity\PublicApi;

use Illuminate\Http\Request;
use stdClass;

interface PurchaseAccess
{
    public const READ = 'purchases.read';

    public const WRITE = 'purchases.manage';

    /** Call within a transaction, using the actual verified device fingerprint. */
    public function authorize(string $token, string $fingerprint, int $now, bool $write = false): ?stdClass;

    /** Director or explicitly delegated Manager, current device branch only. */
    public function authorizePricing(string $token, string $fingerprint, int $now, bool $write = false): ?stdClass;

    /** Fresh, single-use MFA for Director publication; caller holds the identity transaction lock. */
    public function approvePricing(string $token, string $fingerprint, int $now, string $code): bool;

    public function fingerprint(Request $request): ?string;
}
