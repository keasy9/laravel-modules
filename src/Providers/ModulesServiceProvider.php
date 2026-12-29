<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Providers;

use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Keasy9\LaravelModules\Console\Commands\MakeComponentCommand;
use Keasy9\LaravelModules\Console\Commands\MakeConsoleCommand;
use Keasy9\LaravelModules\Console\Commands\MakeControllerCommand;
use Keasy9\LaravelModules\Console\Commands\MakeFactoryCommand;
use Keasy9\LaravelModules\Console\Commands\MakeJobCommand;
use Keasy9\LaravelModules\Console\Commands\MakeListenerCommand;
use Keasy9\LaravelModules\Console\Commands\MakeMailCommand;
use Keasy9\LaravelModules\Console\Commands\MakeMiddlewareCommand;
use Keasy9\LaravelModules\Console\Commands\MakeMigrationCommand;
use Keasy9\LaravelModules\Console\Commands\MakeModelCommand;
use Keasy9\LaravelModules\Console\Commands\MakeModuleCommand;
use Keasy9\LaravelModules\Console\Commands\MakePolicyCommand;
use Keasy9\LaravelModules\Console\Commands\MakeRequestCommand;
use Keasy9\LaravelModules\Console\Commands\MakeResourceCommand;
use Keasy9\LaravelModules\Console\Commands\MakeSeederCommand;
use Keasy9\LaravelModules\Console\Commands\PruneCommand;
use Keasy9\LaravelModules\Support\ModuleManifest;

/**
 * Регистрирует конфиг пакета, манифест модулей, резолвер фабрик и команды.
 */
class ModulesServiceProvider extends ServiceProvider
{
    /**
     * Консольные команды пакета.
     *
     * @var array<int, class-string<Command>>
     */
    private const COMMANDS = [
        MakeComponentCommand::class,
        MakeConsoleCommand::class,
        MakeControllerCommand::class,
        MakeFactoryCommand::class,
        MakeJobCommand::class,
        MakeListenerCommand::class,
        MakeMailCommand::class,
        MakeMiddlewareCommand::class,
        MakeMigrationCommand::class,
        MakeModelCommand::class,
        MakeModuleCommand::class,
        MakePolicyCommand::class,
        MakeRequestCommand::class,
        MakeResourceCommand::class,
        MakeSeederCommand::class,
        PruneCommand::class,
    ];

    /**
     * Регистрирует конфиг, манифест модулей, резолвер фабрик и команды пакета.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            dirname(__DIR__, 2) . '/config/laravel-modules.php',
            'laravel-modules'
        );

        $this->app->singletonIf(ModuleManifest::class, function (Application $app): ModuleManifest {
            return new ModuleManifest(
                $app['files'],
                $app->basePath(),
                $app->bootstrapPath('cache/modules.php'),
                trim(str_replace('\\', '/', (string) ($app['config']->get('laravel-modules.path') ?: 'modules')), '/'),
                ModuleManifest::normalizeNamespace((string) $app['config']->get('laravel-modules.namespace', 'Modules')),
                (string) $app['config']->get('laravel-modules.cache_version', '2026-12-30T21:15:18'),
            );
        });

        $this->registerFactoryResolver($this->app->make(ModuleManifest::class)->namespace());

        foreach ($this->app->make(ModuleManifest::class)->providers() as $provider) {
            $this->app->register($provider);
        }

        $this->registerCommands();
    }

    /**
     * Регистрирует команды пакета в консольном ядре.
     *
     * При CLI-запуске ядро уже создано до регистрации провайдеров, поэтому
     * команды добавляются сразу; afterResolving покрывает случай, когда ядро
     * создаётся позже (тесты, долгоживущие процессы). Общий флаг исключает
     * двойное добавление.
     */
    protected function registerCommands(): void
    {
        $added = false;

        $add = function (ConsoleKernel $kernel) use (&$added): void {
            if ($added) {
                return;
            }

            $added = true;
            $kernel->addCommands(self::COMMANDS);
        };

        $this->app->afterResolving(ConsoleKernel::class, $add);

        if ($this->app->resolved(ConsoleKernel::class)) {
            $add($this->app->make(ConsoleKernel::class));
        }
    }

    /**
     * Фабрики моделей модулей ищутся в Database\Factories модуля,
     * остальных моделей — по стандартной конвенции Laravel.
     */
    protected function registerFactoryResolver(string $moduleNamespace): void
    {
        $moduleNamespace = rtrim($moduleNamespace, '\\') . '\\';

        Factory::guessFactoryNamesUsing(function (string $modelName) use ($moduleNamespace): string {
            if (str_starts_with($modelName, $moduleNamespace)) {
                $relative = Str::after($modelName, $moduleNamespace);
                $module = Str::before($relative, '\\');
                $model = Str::contains($relative, '\\Models\\')
                    ? Str::after($relative, '\\Models\\')
                    : Str::after($relative, $module . '\\');

                return rtrim($moduleNamespace, '\\') . '\\' . $module . '\\Database\\Factories\\' . $model . 'Factory';
            }

            $appNamespace = app()->getNamespace();
            $model = Str::startsWith($modelName, $appNamespace . 'Models\\')
                ? Str::after($modelName, $appNamespace . 'Models\\')
                : Str::after($modelName, $appNamespace);

            return Factory::$namespace . $model . 'Factory';
        });
    }

    /**
     * Публикует конфиг пакета в консольном режиме.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                dirname(__DIR__, 2) . '/config/laravel-modules.php' => config_path('laravel-modules.php'),
            ], 'laravel-modules-config');
        }
    }
}
