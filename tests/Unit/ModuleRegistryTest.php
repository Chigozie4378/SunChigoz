<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Shared\ModuleDefinition;
use App\Shared\ModuleRegistry;
use LogicException;
use PHPUnit\Framework\TestCase;

final class ModuleRegistryTest extends TestCase
{
    /** @param list<string> $dependencies */
    private function definition(string $name, array $dependencies = []): ModuleDefinition
    {
        return new ModuleDefinition($name, $name, self::class, $dependencies, [self::class], [], [], [], $name);
    }

    public function test_dependencies_are_ordered_and_only_declared_contracts_allowed(): void
    {
        $registry = new ModuleRegistry([$this->definition('Consumer', ['Owner']), $this->definition('Owner')]);
        self::assertSame(['Owner', 'Consumer'], array_map(fn (ModuleDefinition $module): string => $module->name, $registry->ordered()));
        self::assertTrue($registry->allows('Consumer', 'Owner', self::class));
        self::assertFalse($registry->allows('Consumer', 'Owner', 'InternalModel'));
        self::assertFalse($registry->allows('Owner', 'Consumer', self::class));
    }

    public function test_cycles_are_rejected(): void
    {
        $this->expectException(LogicException::class);
        new ModuleRegistry([$this->definition('A', ['B']), $this->definition('B', ['A'])]);
    }

    public function test_unknown_dependencies_are_rejected(): void
    {
        $this->expectException(LogicException::class);
        new ModuleRegistry([$this->definition('A', ['Missing'])]);
    }

    public function test_duplicate_modules_are_rejected(): void
    {
        $this->expectException(LogicException::class);
        new ModuleRegistry([$this->definition('A'), $this->definition('A')]);
    }
}
