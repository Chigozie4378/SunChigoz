<?php

declare(strict_types=1);

namespace Modules\Organization;

use Illuminate\Support\ServiceProvider;
use Modules\Organization\Application\DatabaseBranches;
use Modules\Organization\PublicApi\Branches;

final class OrganizationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(Branches::class, DatabaseBranches::class);
    }
}
