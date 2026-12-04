<?php

declare(strict_types=1);

namespace Modules\Identity\Domain;

final class SessionWindow
{
    public const ABSOLUTE_SECONDS = 28800;

    public const IDLE_SECONDS = 900;

    public function valid(int $authenticatedAt, int $mfaAt, int $lastSeenAt, int $now): bool
    {
        return $authenticatedAt > 0
            && $authenticatedAt <= $mfaAt && $mfaAt <= $lastSeenAt && $lastSeenAt <= $now
            && $now - $authenticatedAt < self::ABSOLUTE_SECONDS
            && $now - $lastSeenAt < self::IDLE_SECONDS;
    }
}
