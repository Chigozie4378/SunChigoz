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

    public function fingerprint(Request $request): ?string;
}
