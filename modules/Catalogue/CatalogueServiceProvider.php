<?php

declare(strict_types=1);

namespace Modules\Catalogue;

use Illuminate\Support\ServiceProvider;
use Modules\Catalogue\Application\DatabaseMediaAssociations;
use Modules\Catalogue\Application\DatabasePurchaseProducts;
use Modules\Catalogue\PublicApi\MediaAssociations;
use Modules\Catalogue\PublicApi\PurchaseProducts;

final class CatalogueServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(MediaAssociations::class, DatabaseMediaAssociations::class);
        $this->app->bind(PurchaseProducts::class, DatabasePurchaseProducts::class);
    }
}
