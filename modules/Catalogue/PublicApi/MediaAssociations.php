<?php

declare(strict_types=1);

namespace Modules\Catalogue\PublicApi;

use stdClass;

/** Internal owner-service contract: call within a transaction after live write authorization. */
interface MediaAssociations
{
    public function changeMediaLink(stdClass $actor, string $product, stdClass $m, string $action, int $now): string;

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>  $state
     */
    public function recordMediaEvent(stdClass $actor, string $entity, int $id, string $action, ?array $before, array $state, int $now): void;
}
