<?php

declare(strict_types=1);

namespace App\Shared;

use LogicException;

final class ModuleRegistry
{
    /** @var array<string, ModuleDefinition> */
    private array $modules = [];

    /** @param list<ModuleDefinition> $definitions */
    public function __construct(array $definitions)
    {
        foreach ($definitions as $definition) {
            if (isset($this->modules[$definition->name])) {
                throw new LogicException('Duplicate module: '.$definition->name);
            }
            $this->modules[$definition->name] = $definition;
        }
        $this->ordered();
    }

    /** @return list<ModuleDefinition> */
    public function ordered(): array
    {
        $ordered = [];
        $visiting = [];
        foreach (array_keys($this->modules) as $name) {
            $this->visit($name, $ordered, $visiting);
        }

        return array_values($ordered);
    }

    public function allows(string $source, string $target, string $contract): bool
    {
        $from = $this->modules[$source] ?? null;
        $to = $this->modules[$target] ?? null;

        return $from !== null && $to !== null
            && in_array($target, $from->dependencies, true)
            && in_array($contract, $to->contracts, true);
    }

    /**
     * @param  array<string, ModuleDefinition>  $ordered
     * @param  array<string, true>  $visiting
     */
    private function visit(string $name, array &$ordered, array &$visiting): void
    {
        if (isset($ordered[$name])) {
            return;
        }
        if (isset($visiting[$name])) {
            throw new LogicException('Circular module dependency: '.$name);
        }
        $module = $this->modules[$name] ?? throw new LogicException('Unknown module: '.$name);
        $visiting[$name] = true;
        foreach ($module->dependencies as $dependency) {
            $this->visit($dependency, $ordered, $visiting);
        }
        unset($visiting[$name]);
        $ordered[$name] = $module;
    }
}
