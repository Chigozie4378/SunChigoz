<?php

declare(strict_types=1);

namespace Modules\Platform\Infrastructure;

use App\Shared\CorrelationId;
use Modules\Platform\PublicApi\CorrelationIdGenerator;

final class RandomCorrelationIdGenerator implements CorrelationIdGenerator
{
    public function generate(): CorrelationId
    {
        return CorrelationId::generate();
    }
}
