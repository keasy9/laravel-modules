<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Tests\Feature;

use Illuminate\Support\ServiceProvider;
use Keasy9\LaravelModules\Providers\ModulesServiceProvider;
use Keasy9\LaravelModules\Support\ModuleManifest;
use Keasy9\LaravelModules\Tests\TestCase;

class ModulesServiceProviderTest extends TestCase
{
    public function test_package_configuration_is_merged(): void
    {
        $this->assertSame('modules', config('laravel-modules.path'));
        $this->assertSame('Modules', config('laravel-modules.namespace'));
        $this->assertSame('2026-12-30T21:15:18', config('laravel-modules.cache_version'));
    }

    public function test_package_config_is_publishable(): void
    {
        $source = realpath(__DIR__ . '/../../config/laravel-modules.php');

        $paths = ServiceProvider::pathsToPublish(ModulesServiceProvider::class, 'laravel-modules-config');

        $this->assertArrayHasKey($source, $paths);
        $this->assertSame(config_path('laravel-modules.php'), $paths[$source]);

        $this->artisan('vendor:publish', ['--tag' => 'laravel-modules-config'])->assertSuccessful();
        $this->assertFileExists(config_path('laravel-modules.php'));
    }

    public function test_module_manifest_is_registered_as_singleton(): void
    {
        $first = $this->app->make(ModuleManifest::class);
        $second = $this->app->make(ModuleManifest::class);

        $this->assertInstanceOf(ModuleManifest::class, $first);
        $this->assertSame($first, $second);
        $this->assertSame('Modules', $first->namespace());
        $this->assertSame(['Blog', 'Shop'], array_keys($first->modules()));
    }

    public function test_module_providers_are_registered_automatically(): void
    {
        $this->assertTrue($this->app->providerIsLoaded(\Modules\Blog\Providers\ModuleServiceProvider::class));
    }

    public function test_package_commands_are_registered(): void
    {
        $commands = array_keys($this->app->make(\Illuminate\Contracts\Console\Kernel::class)->all());

        foreach ([
            'make:module',
            'make:model',
            'make:component',
            'make:command',
            'make:controller',
            'make:factory',
            'make:job',
            'make:listener',
            'make:mail',
            'make:middleware',
            'make:migration',
            'make:policy',
            'make:request',
            'make:resource',
            'make:seeder',
            'model:prune',
        ] as $command) {
            $this->assertContains($command, $commands, "Command [{$command}] is not registered.");
        }
    }
}
