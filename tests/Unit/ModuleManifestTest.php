<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Tests\Unit;

use Illuminate\Filesystem\Filesystem;
use InvalidArgumentException;
use Keasy9\LaravelModules\Dto\Module;
use Keasy9\LaravelModules\Support\ModuleManifest;
use Keasy9\LaravelModules\Tests\TestCase;
use Modules\Blog\Database\Seeders\BlogSeeder;
use Modules\Blog\Models\ExplicitObservedModel;
use Modules\Blog\Models\Nested\NestedModel;
use Modules\Blog\Models\NotAModel;
use Modules\Blog\Models\Post;
use Modules\Blog\Models\PrunablePost;
use Modules\Blog\Providers\ModuleServiceProvider as BlogModuleServiceProvider;

class ModuleManifestTest extends TestCase
{
    protected function manifest(?string $cachePath = null, ?string $modulesDir = null, string $namespace = 'Modules', string $cacheVersion = 'v1'): ModuleManifest
    {
        return new ModuleManifest(
            new Filesystem(),
            self::$tempBasePath,
            $cachePath ?? self::$tempBasePath . '/bootstrap/cache/test-modules.php',
            $modulesDir ?? 'modules',
            $namespace,
            $cacheVersion,
        );
    }

    public function test_normalize_namespace_handles_slashes_and_empty_values(): void
    {
        $this->assertSame('Modules', ModuleManifest::normalizeNamespace(''));
        $this->assertSame('Modules', ModuleManifest::normalizeNamespace('///'));
        $this->assertSame('Modules', ModuleManifest::normalizeNamespace('/Modules/'));
        $this->assertSame('App\\Modules', ModuleManifest::normalizeNamespace('/App/Modules/'));
        $this->assertSame('App\\Modules', ModuleManifest::normalizeNamespace('\\App\\Modules\\'));
        $this->assertSame('Foo\\Bar', ModuleManifest::normalizeNamespace(' Foo/Bar '));
    }

    public function test_namespace_is_normalized_from_constructor(): void
    {
        $manifest = $this->manifest(namespace: '/App/Modules/');

        $this->assertSame('App\\Modules', $manifest->namespace());
    }

    public function test_modules_discovers_all_module_directories_sorted(): void
    {
        // Files in modules root must not be treated as modules.
        file_put_contents(self::$tempBasePath . '/modules/NotAModule.php', '<?php');

        $modules = $this->manifest()->modules();

        $this->assertSame(['Blog', 'Shop'], array_keys($modules));
        $this->assertInstanceOf(Module::class, $modules['Blog']);
        $this->assertSame('Blog', $modules['Blog']->name);
        $this->assertSame('modules/Blog', $modules['Blog']->path);
        $this->assertSame('Modules\\Blog\\', $modules['Blog']->namespace);
        $this->assertSame('Shop', $modules['Shop']->name);
        $this->assertSame('modules/Shop', $modules['Shop']->path);
        $this->assertSame('Modules\\Shop\\', $modules['Shop']->namespace);
    }

    public function test_modules_returns_empty_array_when_modules_directory_missing(): void
    {
        $manifest = $this->manifest(modulesDir: 'missing_modules');

        $this->assertSame([], $manifest->modules());
        $this->assertSame([], $manifest->providers());
    }

    public function test_modules_can_include_app_pseudo_module(): void
    {
        $manifest = $this->manifest();

        $this->assertSame(['Blog', 'Shop'], array_keys($manifest->modules()));

        $withApp = $manifest->modules(true);
        $this->assertSame(['app', 'Blog', 'Shop'], array_keys($withApp));
        $this->assertSame('app', $withApp['app']->name);
        $this->assertSame('App\\', $withApp['app']->namespace);

        $withoutApp = $manifest->modules(false);
        $this->assertSame(['Blog', 'Shop'], array_keys($withoutApp));
    }

    public function test_providers_returns_only_valid_service_providers(): void
    {
        $files = new Filesystem();
        $files->ensureDirectoryExists(self::$tempBasePath . '/modules/BadService/Providers');
        $files->put(
            self::$tempBasePath . '/modules/BadService/Providers/ModuleServiceProvider.php',
            "<?php\nnamespace Modules\\BadService\\Providers;\nclass ModuleServiceProvider {}\n",
        );

        $files->ensureDirectoryExists(self::$tempBasePath . '/modules/AbstractService/Providers');
        $files->put(
            self::$tempBasePath . '/modules/AbstractService/Providers/ModuleServiceProvider.php',
            "<?php\nnamespace Modules\\AbstractService\\Providers;\nabstract class ModuleServiceProvider extends \\Illuminate\\Support\\ServiceProvider {}\n",
        );

        $providers = $this->manifest()->providers();

        $this->assertSame([BlogModuleServiceProvider::class], $providers);
    }

    public function test_provider_is_detected_after_provider_file_is_added_and_cache_rebuilds(): void
    {
        $cachePath = self::$tempBasePath . '/bootstrap/cache/providers-test.php';
        $manifest = $this->manifest($cachePath);

        $this->assertSame([BlogModuleServiceProvider::class], $manifest->providers());

        $files = new Filesystem();
        $files->ensureDirectoryExists(self::$tempBasePath . '/modules/Shop/Providers');
        $files->put(
            self::$tempBasePath . '/modules/Shop/Providers/ModuleServiceProvider.php',
            <<<'PHP'
<?php
namespace Modules\Shop\Providers;
use Keasy9\LaravelModules\Providers\BaseModuleProvider;
class ModuleServiceProvider extends BaseModuleProvider
{
}
PHP,
        );

        $providers = $this->manifest($cachePath)->providers();

        $this->assertSame([
            BlogModuleServiceProvider::class,
            \Modules\Shop\Providers\ModuleServiceProvider::class,
        ], $providers);
    }

    public function test_module_path_returns_absolute_and_nested_paths(): void
    {
        $manifest = $this->manifest();

        $this->assertSame(
            self::$tempBasePath . '/modules/Blog',
            $manifest->modulePath('Blog'),
        );
        $this->assertSame(
            self::$tempBasePath . '/modules/Blog/Database/Migrations',
            $manifest->modulePath('Blog', 'Database', 'Migrations'),
        );
        $this->assertSame(
            self::$tempBasePath . '/modules/Blog/foo/bar',
            $manifest->modulePath(new Module('Blog', 'modules/Blog', 'Modules\\Blog\\'), '/foo/', '\\bar\\'),
        );
    }

    public function test_module_path_supports_absolute_module_dto_path(): void
    {
        $manifest = $this->manifest();
        $absolute = self::$tempBasePath . '/modules/Blog';

        $this->assertSame($absolute, $manifest->modulePath(new Module('Blog', $absolute, 'Modules\\Blog\\')));
        $this->assertSame($absolute . '/Models', $manifest->modulePath(new Module('Blog', $absolute, 'Modules\\Blog\\'), 'Models'));
    }

    public function test_module_path_throws_for_unknown_module(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Module [Unknown] not found.');

        $this->manifest()->modulePath('Unknown');
    }

    public function test_model_paths_returns_existing_directories(): void
    {
        $manifest = $this->manifest();

        $this->assertSame([
            self::$tempBasePath . '/modules/Blog/Models',
        ], $manifest->modelPaths());

        $this->assertSame([
            self::$tempBasePath . '/app/Models',
            self::$tempBasePath . '/modules/Blog/Models',
        ], $manifest->modelPaths(addApp: true));

        $this->assertSame([
            self::$tempBasePath . '/modules/Blog/Models',
        ], $manifest->modelPaths('Blog', false));

        $this->assertSame([], $manifest->modelPaths('Shop', false));
        $this->assertSame([], $manifest->modelPaths('Unknown'));
    }

    public function test_models_returns_eloquent_models_from_modules_and_app(): void
    {
        $manifest = $this->manifest();
        $models = $manifest->models();

        $this->assertContains(Post::class, $models);
        $this->assertContains(NestedModel::class, $models);
        $this->assertContains(ExplicitObservedModel::class, $models);
        $this->assertContains(PrunablePost::class, $models);
        $this->assertNotContains(\App\Models\Article::class, $models);
        $this->assertNotContains(NotAModel::class, $models);

        $modelsWithApp = $manifest->models(addApp: true);
        $this->assertContains(\App\Models\Article::class, $modelsWithApp);

        $sorted = $modelsWithApp;
        sort($sorted);
        $this->assertSame($sorted, $modelsWithApp);
        $this->assertSame(array_values(array_unique($modelsWithApp)), $modelsWithApp);
    }

    public function test_models_can_be_filtered_by_module(): void
    {
        $manifest = $this->manifest();

        $blogModels = $manifest->models('Blog', false);
        $this->assertContains(Post::class, $blogModels);
        $this->assertNotContains(\App\Models\Article::class, $blogModels);

        $this->assertSame([], $manifest->models('Shop', false));
        $this->assertSame([], $manifest->models('Unknown'));
    }

    public function test_models_in_paths_resolves_classes_from_arbitrary_paths(): void
    {
        $manifest = $this->manifest();

        $moduleModels = $manifest->modelsInPaths([
            self::$tempBasePath . '/modules/Blog/Models',
            self::$tempBasePath . '/does-not-exist',
        ]);

        $this->assertContains(Post::class, $moduleModels);
        $this->assertContains(NestedModel::class, $moduleModels);
        $this->assertNotContains(NotAModel::class, $moduleModels);

        $appModels = $manifest->modelsInPaths([self::$tempBasePath . '/app/Models']);
        $this->assertSame([
            \App\Models\Article::class,
            \App\Models\User::class,
        ], $appModels);
    }

    public function test_models_in_paths_ignores_files_outside_base_path(): void
    {
        $outside = sys_get_temp_dir() . '/laravel-modules-outside-' . bin2hex(random_bytes(4));
        mkdir($outside);
        file_put_contents($outside . '/OutsideModel.php', "<?php\nnamespace App\\Models;\nclass OutsideModel extends \\Illuminate\\Database\\Eloquent\\Model {}\n");

        try {
            $this->assertSame([], $this->manifest()->modelsInPaths([$outside]));
        } finally {
            unlink($outside . '/OutsideModel.php');
            rmdir($outside);
        }
    }

    public function test_seeders_returns_seeder_classes_and_skips_abstract_and_invalid_classes(): void
    {
        $manifest = $this->manifest();

        $this->assertSame([BlogSeeder::class], $manifest->seeders());
        $this->assertSame([BlogSeeder::class], $manifest->seeders('Blog'));
        $this->assertSame([], $manifest->seeders('Shop'));
        $this->assertSame([], $manifest->seeders('Unknown'));
    }

    public function test_manifest_is_cached_and_clear_removes_cache_and_memory(): void
    {
        $cachePath = self::$tempBasePath . '/bootstrap/cache/clear-test.php';
        $manifest = $this->manifest($cachePath);

        $this->assertNotEmpty($manifest->modules());
        $this->assertFileExists($cachePath);

        $manifest->clear();
        $this->assertFileDoesNotExist($cachePath);

        mkdir(self::$tempBasePath . '/modules/AfterClear');
        $modules = $manifest->modules();

        $this->assertArrayHasKey('AfterClear', $modules);
        $this->assertFileExists($cachePath);
    }

    public function test_new_manifest_instance_rebuilds_cache_when_modules_structure_changes(): void
    {
        $cachePath = self::$tempBasePath . '/bootstrap/cache/auto-rebuild.php';
        $first = $this->manifest($cachePath);

        $this->assertSame(['Blog', 'Shop'], array_keys($first->modules()));

        mkdir(self::$tempBasePath . '/modules/LateModule');

        $second = $this->manifest($cachePath);
        $this->assertSame(['Blog', 'LateModule', 'Shop'], array_keys($second->modules()));
    }

    public function test_manifest_reads_valid_cache_when_fingerprint_matches(): void
    {
        $cachePath = self::$tempBasePath . '/bootstrap/cache/read-cache.php';
        $manifest = $this->manifest($cachePath);
        $manifest->modules();

        $cached = require $cachePath;
        $cached['modules']['FromCache'] = [
            'name' => 'FromCache',
            'path' => 'modules/FromCache',
            'namespace' => 'Modules\\FromCache\\',
        ];
        file_put_contents($cachePath, '<?php return ' . var_export($cached, true) . ';' . PHP_EOL);

        $modules = $this->manifest($cachePath)->modules();

        $this->assertArrayHasKey('FromCache', $modules);
        $this->assertSame('modules/FromCache', $modules['FromCache']->path);
    }

    public function test_manifest_rebuilds_when_cached_fingerprint_is_outdated(): void
    {
        $cachePath = self::$tempBasePath . '/bootstrap/cache/outdated-cache.php';
        $manifest = $this->manifest($cachePath);
        $manifest->modules();

        $cached = require $cachePath;
        $cached['fingerprint'] = 'outdated';
        $cached['modules']['Stale'] = [
            'name' => 'Stale',
            'path' => 'modules/Stale',
            'namespace' => 'Modules\\Stale\\',
        ];
        file_put_contents($cachePath, '<?php return ' . var_export($cached, true) . ';' . PHP_EOL);

        $modules = $this->manifest($cachePath)->modules();

        $this->assertArrayNotHasKey('Stale', $modules);
        $this->assertSame(['Blog', 'Shop'], array_keys($modules));
    }

    public function test_manifest_rebuilds_when_cache_version_changes(): void
    {
        $cachePath = self::$tempBasePath . '/bootstrap/cache/version-cache.php';
        $first = $this->manifest($cachePath, cacheVersion: 'v1');
        $first->modules();

        $cached = require $cachePath;
        $cached['modules']['Versioned'] = [
            'name' => 'Versioned',
            'path' => 'modules/Versioned',
            'namespace' => 'Modules\\Versioned\\',
        ];
        // Keep original fingerprint so only the changed cache version forces a rebuild.
        file_put_contents($cachePath, '<?php return ' . var_export($cached, true) . ';' . PHP_EOL);

        $modules = $this->manifest($cachePath, cacheVersion: 'v2')->modules();

        $this->assertArrayNotHasKey('Versioned', $modules);
    }

    public function test_manifest_rebuilds_when_cache_file_is_corrupted_or_not_array(): void
    {
        $cachePath = self::$tempBasePath . '/bootstrap/cache/corrupted.php';
        file_put_contents($cachePath, '<?php return "not-an-array";');

        $manifest = $this->manifest($cachePath);
        $this->assertSame(['Blog', 'Shop'], array_keys($manifest->modules()));

        file_put_contents($cachePath, '<?php return [this is broken');
        $manifest = $this->manifest($cachePath);
        $this->assertSame(['Blog', 'Shop'], array_keys($manifest->modules()));
    }

    public function test_manifest_still_works_when_cache_cannot_be_written(): void
    {
        $blocker = self::$tempBasePath . '/blocked-cache-path';
        file_put_contents($blocker, 'file');

        $manifest = $this->manifest($blocker . '/nested/modules.php');

        $this->assertSame(['Blog', 'Shop'], array_keys($manifest->modules()));
    }
}
