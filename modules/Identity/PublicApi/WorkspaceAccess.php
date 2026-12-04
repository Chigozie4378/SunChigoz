<?php

declare(strict_types=1);

namespace Modules\Identity\PublicApi;

interface WorkspaceAccess
{
    /**
     * Read-only authorization check, not authentication or session issuance.
     * The certificate digest MUST come from a verified, trusted mTLS ingress,
     * never from browser input or a raw request header. No HTTP caller exists yet.
     */
    public function allows(string $sessionHash, string $verifiedCertificateSha256, int $branchId, int $now): bool;
}
