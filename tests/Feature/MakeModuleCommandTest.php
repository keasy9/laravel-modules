<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Tests\Feature;

use Keasy9\LaravelModules\Support\ModuleManifest;
use Keasy9\LaravelModules\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class MakeModuleCommandTest extends TestCase
{
    public function test_it_creates_module_structure_from_stubs(): void
    {
        $this->artisan('make:module', ['moduleName' => 'fresh'])->assertSuccessful();

        $provider = self::$tempBasePath . '/modules/Fresh/Providers/ModuleServiceProvider.php';
        $route = self::$tempBasePath . '/modules/Fresh/routes/web.php';

        $this->assertFileExists($provider);
        $this->assertFileExists($route);
        $this->assertStringContainsString('namespace Modules\\Fresh\\Providers;', file_get_contents($provider));
        $this->assertStringContainsString('use Keasy9\\LaravelModules\\Providers\\BaseModuleProvider;', file_get_contents($provider));
        $this->assertStringContainsString('use Modules\\Fresh\\Http\\Controllers;', file_get_contents($route));

        $manifest = $this->app->make(ModuleManifest::class);
        $this->assertArrayHasKey('Fresh', $manifest->modules());
        $this->assertContains(\Modules\Fresh\Providers\ModuleServiceProvider::class, $manifest->providers());
    }

    #[DataProvider('invalidModuleNames')]
    public function test_it_rejects_invalid_module_names(string $name): void
    {
        $this->artisan('make:module', ['moduleName' => $name])->assertFailed();

        $this->assertFileDoesNotExist(self::$tempBasePath . '/modules/' . ucfirst($name) . '/Providers/ModuleServiceProvider.php');
    }

    public static function invalidModuleNames(): array
    {
        return [
            'starts with digit' => ['123Blog'],
            'contains dash' => ['my-blog'],
            'contains space' => ['my blog'],
            'contains slash' => ['my/blog'],
            'empty' => [''],
        ];
    }

    public function test_it_rejects_existing_module(): void
    {
        $this->artisan('make:module', ['moduleName' => 'Blog'])->assertFailed();

        $this->assertFileExists(self::$tempBasePath . '/modules/Blog/Providers/ModuleServiceProvider.php');
    }
}
