<?php

declare(strict_types=1);

namespace Modules\Purchases;

use Illuminate\Support\ServiceProvider;
use Modules\Purchases\Application\DatabasePricingRead;
use Modules\Purchases\PublicApi\PricingRead;

final class PurchasesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PricingRead::class, DatabasePricingRead::class);
    }
}
