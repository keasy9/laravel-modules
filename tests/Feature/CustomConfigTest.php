<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Tests\Feature;

use Illuminate\Support\Facades\Route;
use Keasy9\LaravelModules\Support\ModuleManifest;
use Keasy9\LaravelModules\Tests\TestCase;

class CustomConfigTest extends TestCase
{
    protected function fixtureModulesPath(): string
    {
        return __DIR__ . '/../Fixtures/CustomModules';
    }

    protected function targetModulesDirectory(): string
    {
        return 'custom_modules';
    }

    protected function resolveApplicationConfiguration($app): void
    {
        parent::resolveApplicationConfiguration($app);

        $app['config']->set('laravel-modules.path', 'custom_modules');
        $app['config']->set('laravel-modules.namespace', 'Custom\\Modules');
    }

    public function test_custom_path_and_namespace_are_used_by_module_manifest_and_provider(): void
    {
        $this->assertSame('custom_modules', config('laravel-modules.path'));
        $this->assertSame('Custom\\Modules', config('laravel-modules.namespace'));

        $manifest = $this->app->make(ModuleManifest::class);
        $this->assertSame('Custom\\Modules', $manifest->namespace());
        $this->assertSame(['Blog'], array_keys($manifest->modules()));
        $this->assertSame('custom_modules/Blog', $manifest->modules()['Blog']->path);
        $this->assertSame('Custom\\Modules\\Blog\\', $manifest->modules()['Blog']->namespace);
        $this->assertSame(
            [\Custom\Modules\Blog\Providers\ModuleServiceProvider::class],
            $manifest->providers(),
        );
    }

    public function test_custom_module_provider_registers_resources_with_custom_path(): void
    {
        $this->assertTrue(config('blog.custom'));
        $this->assertTrue(Route::has('custom.blog'));
        $this->get('/custom-blog')->assertOk()->assertSee('custom');
    }

    public function test_make_module_uses_configured_path_and_namespace(): void
    {
        $this->artisan('make:module', ['moduleName' => 'fresh'])->assertSuccessful();

        $provider = self::$tempBasePath . '/custom_modules/Fresh/Providers/ModuleServiceProvider.php';
        $route = self::$tempBasePath . '/custom_modules/Fresh/routes/web.php';

        $this->assertFileExists($provider);
        $this->assertFileExists($route);
        $this->assertStringContainsString('namespace Custom\\Modules\\Fresh\\Providers;', file_get_contents($provider));
        $this->assertStringContainsString('use Custom\\Modules\\Fresh\\Http\\Controllers;', file_get_contents($route));

        $modules = $this->app->make(ModuleManifest::class)->modules();
        $this->assertArrayHasKey('Fresh', $modules);
        $this->assertSame('custom_modules/Fresh', $modules['Fresh']->path);
        $this->assertSame('Custom\\Modules\\Fresh\\', $modules['Fresh']->namespace);
    }
}
