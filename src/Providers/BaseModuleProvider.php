<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Providers;

use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Events\ShouldBeDiscovered;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Reflector;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use ReflectionClass;
use ReflectionException;
use Keasy9\LaravelModules\Support\ModuleManifest;
use ReflectionMethod;
use Symfony\Component\Finder\Finder;

/**
 * Базовый провайдер модуля: подключает конфиги, миграции, ресурсы, события,
 * observer'ы, команды и роуты по стандартным конвенциям модулей.
 */
abstract class BaseModuleProvider extends ServiceProvider
{
    /**
     * Корневой namespace модулей из конфига пакета.
     */
    private readonly string $rootNamespace;

    /**
     * Название модуля, вычисленное из namespace провайдера.
     */
    private readonly string $moduleName;

    /**
     * Создаёт провайдер модуля и определяет его название из namespace.
     *
     * @param Application $app Экземпляр приложения.
     */
    public function __construct($app)
    {
        parent::__construct($app);

        $this->rootNamespace = ModuleManifest::normalizeNamespace(
            (string) config('laravel-modules.namespace'),
        );

        $this->moduleName = Str::of(static::class)
            ->after($this->rootNamespace . '\\')
            ->before('\\')
            ->toString();
    }

    /**
     * Регистрирует конфиги модуля и консольные команды.
     */
    public function register(): void
    {
        $this->registerConfig();

        if ($this->app->runningInConsole()) {
            $this->loadCommands();
        }
    }

    /**
     * Регистрирует ресурсы, события, observer'ы, миграции и отложенную загрузку роутов.
     */
    public function boot(): void
    {
        $this->registerMigrations();
        $this->registerResources();
        $this->registerEvents();

        $this->booted(function (): void {
            $channelsPath = $this->modulePath('routes', 'channels.php');
            if (is_file($channelsPath)) {
                require $channelsPath;
            }

            if ($this->app->routesAreCached()) {
                return;
            }

            $this->loadRoutes();

            $this->app->booted(function (): void {
                $this->app['router']->getRoutes()->refreshNameLookups();
                $this->app['router']->getRoutes()->refreshActionLookups();
            });
        });
    }

    /**
     * Возвращает абсолютный путь внутри директории модуля по переданным сегментам.
     */
    protected function modulePath(string ...$path): string
    {
        return base_path(
            trim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $this->modulesDir()), DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR
            . $this->moduleName
            . DIRECTORY_SEPARATOR
            . implode(DIRECTORY_SEPARATOR, $path),
        );
    }

    /**
     * Возвращает директорию модулей из конфига пакета.
     */
    protected function modulesDir(): string
    {
        return (string) config('laravel-modules.path');
    }

    /**
     * Собирает namespace модуля с переданным суффиксом из сегментов.
     */
    protected function moduleNamespace(string ...$path): string
    {
        $nsSep = '\\';

        return implode($nsSep, [$this->rootNamespace, $this->moduleName, ...$path]);
    }

    /**
     * Преобразует путь к PHP-файлу модуля в полное имя класса.
     *
     * Класс вычисляется относительно корня модуля (а не base_path() + path из
     * конфига), поэтому работает при любом расположении модулей, в том числе
     * через симлинки или вложенные пути. Если файл лежит вне модуля,
     * возвращается пустая строка — класс заведомо не существует.
     */
    protected function classFromFile(string $file): string
    {
        $moduleRoot = realpath($this->modulePath()) ?: $this->modulePath();
        $prefix = $moduleRoot . DIRECTORY_SEPARATOR;

        if (! str_starts_with($file, $prefix)) {
            return '';
        }

        $relative = substr($file, strlen($prefix));

        return $this->moduleNamespace() . '\\'
            . str_replace(['/', '.php'], ['\\', ''], str_replace('\\', '/', $relative));
    }

    /**
     * Возвращает рефлексию неабстрактного класса или null, если класс недоступен.
     */
    protected function reflectClass(string $class): ?ReflectionClass
    {
        if (!class_exists($class)) {
            return null;
        }

        try {
            $reflection = new ReflectionClass($class);
        } catch (ReflectionException) {
            return null;
        }

        return $reflection->isAbstract() ? null : $reflection;
    }

    /**
     * Конфиги модуля из config/*.php подключаются под ключом по имени файла.
     */
    protected function registerConfig(): void
    {
        foreach ($this->getConfigFiles() as $file) {
            $this->mergeConfigFrom($file, basename($file, '.php'));
        }
    }

    /**
     * Возвращает список PHP-файлов конфигурации модуля.
     *
     * @return string[]
     */
    protected function getConfigFiles(): array
    {
        $configPath = $this->modulePath('config');

        if (!is_dir($configPath)) {
            return [];
        }

        return glob($configPath . DIRECTORY_SEPARATOR . '*.php') ?: [];
    }

    /**
     * Подключает миграции модуля из Database/Migrations.
     */
    protected function registerMigrations(): void
    {
        $migrationsPath = $this->modulePath('Database', 'Migrations');

        if (is_dir($migrationsPath)) {
            $this->loadMigrationsFrom($migrationsPath);
        }
    }

    /**
     * Подключает представления, переводы и Blade-компоненты модуля.
     */
    protected function registerResources(): void
    {
        $moduleName = $this->moduleName;
        $kebabModuleName = Str::kebab($moduleName);

        $viewsPath = $this->modulePath('resources', 'views');
        if (is_dir($viewsPath)) {
            $this->loadViewsFrom($viewsPath, $kebabModuleName);
        }

        $langPath = $this->modulePath('resources', 'lang');
        if (is_dir($langPath)) {
            $this->loadTranslationsFrom($langPath, $kebabModuleName);
            $this->loadJsonTranslationsFrom($langPath);
        }

        Blade::componentNamespace($this->moduleNamespace('View', 'Components'), $kebabModuleName);

        $componentsPath = $this->modulePath('resources', 'views', 'components');
        if (is_dir($componentsPath)) {
            Blade::anonymousComponentPath($componentsPath, $kebabModuleName);
        }
    }

    /**
     * Регистрация слушателей и observer'ов модуля по конвенциям.
     */
    protected function registerEvents(): void
    {
        foreach ($this->discoverListeners() as $event => $listeners) {
            foreach (array_unique($listeners) as $listener) {
                Event::listen($event, $listener);
            }
        }

        foreach ($this->discoverObservers() as $model => $observers) {
            $model::observe(array_values(array_unique($observers)));
        }
    }

    /**
     * Обнаруживает слушателей в директории Listeners по типам параметров handle-методов.
     *
     * @return array<string, array<int, string>>
     */
    protected function discoverListeners(): array
    {
        $listenersPath = $this->modulePath('Listeners');

        if (!is_dir($listenersPath)) {
            return [];
        }

        $events = [];

        foreach ((new Finder())->in($listenersPath)->files()->name('*.php') as $file) {
            $class = $this->classFromFile($file->getRealPath());
            $reflection = $this->reflectClass($class);

            if (!$reflection || !$reflection->isInstantiable()) {
                continue;
            }

            if ($reflection->implementsInterface(ShouldBeDiscovered::class)
                && $class::shouldBeDiscovered() === false) {
                continue;
            }

            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if ((!Str::is('handle*', $method->getName()) && $method->getName() !== '__invoke')
                    || !isset($method->getParameters()[0])) {
                    continue;
                }

                foreach (Reflector::getParameterClassNames($method->getParameters()[0]) as $event) {
                    $events[$event][] = $class . '@' . $method->getName();
                }
            }
        }

        return $events;
    }

    /**
     * Observer'ы ищутся по конвенции: Observers\FooObserver -> Models\Foo.
     *
     * @return array<string, string[]>
     */
    protected function discoverObservers(): array
    {
        $observersPath = $this->modulePath('Observers');

        if (!is_dir($observersPath)) {
            return [];
        }

        $observers = [];

        foreach ((new Finder())->in($observersPath)->files()->name('*.php') as $file) {
            $observer = $this->classFromFile($file->getRealPath());
            $reflection = $this->reflectClass($observer);

            if (!$reflection || !$reflection->isInstantiable()) {
                continue;
            }

            $shortName = $reflection->getShortName();

            if (!str_ends_with($shortName, 'Observer')) {
                continue;
            }

            $modelShortName = substr($shortName, 0, -strlen('Observer'));
            $modelNamespace = Str::replaceLast('\\Observers', '\\Models', $reflection->getNamespaceName());
            $model = $modelNamespace . '\\' . $modelShortName;

            if (!class_exists($model) || !is_subclass_of($model, Model::class)) {
                continue;
            }

            $observers[$model][] = $observer;
        }

        return $observers;
    }

    /**
     * Подключение консольных команд модуля: классы из Console/Commands
     * и файл routes/console.php, если они существуют.
     */
    protected function loadCommands(): void
    {
        $consolePath = $this->modulePath('routes', 'console.php');
        if (is_file($consolePath)) {
            app(ConsoleKernel::class)->addCommandRoutePaths([$consolePath]);
        }

        $commandsPath = $this->modulePath('Console', 'Commands');
        if (!is_dir($commandsPath)) {
            return;
        }

        $commands = [];

        foreach ((new Finder())->in($commandsPath)->files()->name('*.php') as $commandFile) {
            $command = $this->classFromFile($commandFile->getRealPath());

            if (!is_subclass_of($command, Command::class)) {
                continue;
            }

            if ($this->reflectClass($command) === null) {
                continue;
            }

            $commands[] = $command;
        }

        if ($commands !== []) {
            $this->commands($commands);
        }
    }

    /**
     * Подключение роутов модуля аналогично штатному withRouting() Laravel:
     * web-роуты с middleware web, api-роуты с middleware api и префиксом /api.
     */
    protected function loadRoutes(): void
    {
        $webPath = $this->modulePath('routes', 'web.php');
        if (is_file($webPath)) {
            Route::middleware('web')->group($webPath);
        }

        $apiPath = $this->modulePath('routes', 'api.php');
        if (is_file($apiPath)) {
            Route::middleware('api')->prefix('api')->group($apiPath);
        }
    }
}
