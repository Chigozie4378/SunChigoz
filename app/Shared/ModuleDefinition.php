<?php

declare(strict_types=1);

namespace App\Shared;

final readonly class ModuleDefinition
{
    /**
     * @param  class-string  $provider
     * @param  list<string>  $dependencies
     * @param  list<class-string>  $contracts
     * @param  list<string>  $migrations
     * @param  list<string>  $permissions
     * @param  list<string>  $events
     */
    public function __construct(
        public string $name,
        public string $owner,
        public string $provider,
        public array $dependencies,
        public array $contracts,
        public array $migrations,
        public array $permissions,
        public array $events,
        public string $testOwner,
    ) {}
}
