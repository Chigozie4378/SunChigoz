<?php

declare(strict_types=1);

namespace Modules\Identity;

use Illuminate\Support\ServiceProvider;
use Modules\Identity\Application\DatabaseCatalogueAccess;
use Modules\Identity\Application\DatabasePurchaseAccess;
use Modules\Identity\Application\DatabaseWorkspaceAccess;
use Modules\Identity\Console\ActivateDirector;
use Modules\Identity\Console\StageDirector;
use Modules\Identity\Console\StageFirstDevice;
use Modules\Identity\PublicApi\CatalogueAccess;
use Modules\Identity\PublicApi\PurchaseAccess;
use Modules\Identity\PublicApi\WorkspaceAccess;

final class IdentityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(WorkspaceAccess::class, DatabaseWorkspaceAccess::class);
        $this->app->bind(CatalogueAccess::class, DatabaseCatalogueAccess::class);
        $this->app->bind(PurchaseAccess::class, DatabasePurchaseAccess::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([StageDirector::class, StageFirstDevice::class, ActivateDirector::class]);
        }
    }
}
