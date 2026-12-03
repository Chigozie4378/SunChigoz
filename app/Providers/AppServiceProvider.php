<?php

declare(strict_types=1);

namespace App\Providers;

use App\Shared\ModuleDefinition;
use App\Shared\ModuleRegistry;
use Illuminate\Support\ServiceProvider;
use Modules\Platform\PlatformServiceProvider;
use Modules\Platform\PublicApi\CorrelationIdGenerator;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $registry = new ModuleRegistry([
            new ModuleDefinition(
                name: 'Platform',
                owner: 'Platform infrastructure',
                provider: PlatformServiceProvider::class,
                dependencies: [],
                contracts: [CorrelationIdGenerator::class],
                migrations: ['database/migrations/2026_12_03_000001_create_platform_queue_tables.php'],
                permissions: [],
                events: [],
                testOwner: 'Platform',
            ),
        ]);

        $this->app->instance(ModuleRegistry::class, $registry);
        foreach ($registry->ordered() as $module) {
            if (! is_subclass_of($module->provider, ServiceProvider::class)) {
                throw new \LogicException('Invalid module provider: '.$module->name);
            }
            $this->app->register($module->provider);
        }
    }
}
