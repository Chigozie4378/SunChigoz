<?php

declare(strict_types=1);

namespace Modules\Platform;

use Illuminate\Support\ServiceProvider;
use Modules\Platform\Infrastructure\RandomCorrelationIdGenerator;
use Modules\Platform\PublicApi\CorrelationIdGenerator;

final class PlatformServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CorrelationIdGenerator::class, RandomCorrelationIdGenerator::class);
    }
}
