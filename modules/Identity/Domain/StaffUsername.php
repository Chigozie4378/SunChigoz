<?php

declare(strict_types=1);

namespace Modules\Identity\Domain;

final class StaffUsername
{
    public static function normalize(string $value): ?string
    {
        $value = strtolower(trim($value));

        return preg_match('/^[a-z][a-z0-9._-]{2,31}$/D', $value) === 1 ? $value : null;
    }
}
