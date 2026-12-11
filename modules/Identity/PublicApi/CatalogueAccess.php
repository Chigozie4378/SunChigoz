<?php

declare(strict_types=1);

namespace Modules\Identity\PublicApi;

use Illuminate\Http\Request;
use stdClass;

interface CatalogueAccess
{
    public const READ = 'catalogue.read';

    public const WRITE = 'catalogue.manage';

    public function fingerprint(Request $request): ?string;

    /** Call inside the caller's transaction; requires a live device-bound MFA-authenticated session. */
    public function authorize(string $token, string $fingerprint, int $now, bool $write = false): ?stdClass;
}
