<?php

declare(strict_types=1);

namespace Modules\Platform\PublicApi;

use App\Shared\CorrelationId;

interface CorrelationIdGenerator
{
    public function generate(): CorrelationId;
}
