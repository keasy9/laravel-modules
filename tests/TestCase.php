<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Tests;

use Illuminate\Filesystem\Filesystem;
use Keasy9\LaravelModules\Providers\ModulesServiceProvider;
use Modules\Blog\Listeners\DiscoveredHandleListener;
use Modules\Blog\Listeners\DiscoveredInvokableListener;
use Modules\Blog\Listeners\DisabledListener;
use Modules\Blog\Observers\PostObserver;
use Orchestra\Testbench\TestCase as BaseTestCase;

use function Orchestra\Testbench\default_skeleton_path;

abstract class TestCase extends BaseTestCase
{
    protected static ?string $tempBasePath = null;

    protected ?Filesystem $tempFilesystem = null;

    /** @var callable|null */
    protected $tempAutoloader = null;

    public static function applicationBasePath()
    {
        return self::$tempBasePath;
    }

    protected function getPackageProviders($app): array
    {
        return [ModulesServiceProvider::class];
    }

    protected function fixtureModulesPath(): string
    {
        return __DIR__ . '/Fixtures/Modules';
    }

    protected function targetModulesDirectory(): string
    {
        return 'modules';
    }

    protected function setUp(): void
    {
        unset(
            $GLOBALS['blog_channels_loaded'],
            $GLOBALS['blog_console_route_loaded'],
        );

        $this->resetFixtureState();
        $this->prepareTempBasePath();

        parent::setUp();

        $this->registerTempClassAutoloader();
    }

    protected function tearDown(): void
    {
        if ($this->tempAutoloader !== null) {
            spl_autoload_unregister($this->tempAutoloader);
            $this->tempAutoloader = null;
        }

        parent::tearDown();

        if (self::$tempBasePath !== null && is_dir(self::$tempBasePath)) {
            ($this->tempFilesystem ?? new Filesystem())->deleteDirectory(self::$tempBasePath);
        }

        self::$tempBasePath = null;
        $this->tempFilesystem = null;
    }

    protected function prepareTempBasePath(): void
    {
        $files = new Filesystem();
        $basePath = sys_get_temp_dir() . '/laravel-modules-tests-' . bin2hex(random_bytes(6));

        $files->copyDirectory(default_skeleton_path(), $basePath);
        $files->copyDirectory(__DIR__ . '/Fixtures/App', $basePath . '/app');
        $files->copyDirectory(
            $this->fixtureModulesPath(),
            $basePath . '/' . trim($this->targetModulesDirectory(), '/'),
        );

        self::$tempBasePath = $basePath;
        $this->tempFilesystem = $files;
    }

    protected function registerTempClassAutoloader(): void
    {
        $basePath = self::$tempBasePath;
        $namespace = trim((string) config('laravel-modules.namespace', 'Modules'), '\\');
        $modulesDir = trim(str_replace('\\', '/', (string) config('laravel-modules.path', 'modules')), '/');

        $autoloader = static function (string $class) use ($basePath, $namespace, $modulesDir): void {
            $prefix = $namespace . '\\';

            if (! str_starts_with($class, $prefix)) {
                return;
            }

            $relative = substr($class, strlen($prefix));
            $file = $basePath . '/' . $modulesDir . '/' . str_replace('\\', '/', $relative) . '.php';

            if (is_file($file)) {
                require_once $file;
            }
        };

        spl_autoload_register($autoloader);
        $this->tempAutoloader = $autoloader;
    }

    protected function resetFixtureState(): void
    {
        if (class_exists(DiscoveredHandleListener::class)) {
            DiscoveredHandleListener::$handled = 0;
            DiscoveredHandleListener::$handledAgain = 0;
        }

        if (class_exists(DiscoveredInvokableListener::class)) {
            DiscoveredInvokableListener::$handled = 0;
        }

        if (class_exists(DisabledListener::class)) {
            DisabledListener::$handled = 0;
        }

        if (class_exists(PostObserver::class)) {
            PostObserver::$created = 0;
        }
    }
}
