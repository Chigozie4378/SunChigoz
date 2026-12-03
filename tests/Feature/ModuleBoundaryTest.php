<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Shared\ModuleRegistry;
use Illuminate\Support\ServiceProvider;
use PhpParser\Node\Name;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

final class ModuleBoundaryTest extends TestCase
{
    public function test_registered_modules_and_static_dependencies(): void
    {
        $registry = $this->app->make(ModuleRegistry::class);
        $registered = array_map(fn ($module) => $module->name, $registry->ordered());
        $folders = array_map('basename', glob(base_path('modules/*'), GLOB_ONLYDIR) ?: []);
        sort($registered);
        sort($folders);
        self::assertSame($registered, $folders);
        foreach ($registry->ordered() as $module) {
            self::assertTrue(is_subclass_of($module->provider, ServiceProvider::class));
            foreach ($module->contracts as $contract) {
                self::assertStringStartsWith('Modules\\'.$module->name.'\\PublicApi\\', $contract);
                self::assertTrue(interface_exists($contract) || class_exists($contract));
            }
            $this->checkTree(base_path('modules/'.$module->name), $module->name, $registry);
        }
        $this->checkTree(app_path('Shared'), null, $registry);
    }

    private function checkTree(string $directory, ?string $owner, ModuleRegistry $registry): void
    {
        $parser = (new ParserFactory)->createForNewestSupportedVersion();
        $traverser = new NodeTraverser(new NameResolver);
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }
            $nodes = $traverser->traverse($parser->parse((string) file_get_contents($file->getPathname())) ?? []);
            foreach ((new NodeFinder)->findInstanceOf($nodes, Name::class) as $name) {
                $reference = $name->toString();
                if ($owner === null) {
                    self::assertFalse(str_starts_with($reference, 'Illuminate\\') || str_starts_with($reference, 'Symfony\\'), 'Shared kernel must remain framework-independent');
                }
                if (str_starts_with($reference, 'App\\') && $reference !== 'App\\Shared') {
                    self::assertStringStartsWith('App\\Shared\\', $reference, $file->getFilename());
                }
                if (str_starts_with($reference, 'Modules\\')) {
                    $target = explode('\\', $reference)[1];
                    self::assertTrue($owner !== null && ($target === $owner || $registry->allows($owner, $target, $reference)), 'Forbidden reference '.$reference.' in '.$file->getFilename());
                }
            }
        }
    }
}
