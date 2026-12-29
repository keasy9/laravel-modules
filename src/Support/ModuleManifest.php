<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Support;

use DirectoryIterator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Keasy9\LaravelModules\Dto\Module;
use ReflectionClass;
use Symfony\Component\Finder\Finder;
use Throwable;

/**
 * Обнаруживает модули и их провайдеров, кэширует манифест и помогает утилитам
 * получать пути, модели и сидеры модулей.
 */
class ModuleManifest
{
    /**
     * Кэш манифеста в памяти.
     */
    protected ?array $manifest = null;

    /**
     * Создаёт сервис обнаружения модулей.
     */
    public function __construct(
        /**
         * Файловая система.
         */
        protected Filesystem $files,
        /**
         * Базовый путь приложения.
         */
        protected string $basePath,
        /**
         * Путь к файлу кэша манифеста.
         */
        protected string $manifestPath,
        /**
         * Директория модулей.
         */
        protected string $modulesDir = 'modules',
        /**
         * Корневой namespace модулей.
         */
        protected string $namespace = 'Modules',
        /**
         * Версия формата кэша манифеста.
         */
        protected string $cacheVersion = '2026-12-30T21:15:18',
    ) {
        $modulesDir = str_replace('\\', '/', trim($modulesDir)) ?: 'modules';

        $this->modulesDir = str_starts_with($modulesDir, '/') || preg_match('/^[A-Za-z]:\//', $modulesDir)
            ? rtrim($modulesDir, '/')
            : trim($modulesDir, '/');

        $this->namespace = self::normalizeNamespace($namespace);
    }

    /**
     * Приводит корневой namespace модулей к формату без ведущего и конечного слэша.
     */
    public static function normalizeNamespace(string $namespace): string
    {
        return trim(str_replace('/', '\\', trim($namespace)), '\\') ?: 'Modules';
    }

    /**
     * Возвращает корневой namespace модулей без конечного слэша.
     */
    public function namespace(): string
    {
        return $this->namespace;
    }

    /**
     * Получает список всех модулей, включая модули без провайдера.
     * При $addApp = true добавляет приложение как псевдомодуль «app» первым элементом.
     *
     * @return array<string, Module>
     */
    public function modules(bool $addApp = false): array
    {
        $modules = [];

        foreach ($this->getManifest()['modules'] ?? [] as $name => $data) {
            $modules[$name] = new Module(
                name: $data['name'],
                path: $data['path'],
                namespace: $data['namespace'],
            );
        }

        if ($addApp) {
            $modules = ['app' => Module::app()] + $modules;
        }

        return $modules;
    }

    /**
     * Получает список классов провайдеров модулей для регистрации.
     *
     * @return string[]
     */
    public function providers(): array
    {
        return $this->getManifest()['providers'] ?? [];
    }

    /**
     * Возвращает абсолютный путь модуля или вложенный путь внутри него.
     */
    public function modulePath(Module|string $module, string ...$path): string
    {
        if (is_string($module)) {
            $module = $this->modules(true)[$module]
                ?? throw new \InvalidArgumentException("Module [{$module}] not found.");
        }

        $modulePath = str_replace('\\', '/', $module->path);

        if (!str_starts_with($modulePath, '/') && !preg_match('/^[A-Za-z]:\//', $modulePath)) {
            $modulePath = rtrim(str_replace('\\', '/', $this->basePath), '/') . '/' . ltrim($modulePath, '/');
        }

        $modulePath = rtrim($modulePath, '/');

        if ($path !== []) {
            $modulePath .= '/'
                . implode('/', array_map(
                    static fn (string $segment): string => trim(str_replace('\\', '/', $segment), '/'),
                    $path,
                ));
        }

        return $modulePath;
    }

    /**
     * Пути к директориям Models модулей (и приложения при $addApp = true).
     *
     * @return string[]
     */
    public function modelPaths(?string $moduleName = null, bool $addApp = false): array
    {
        $paths = [];

        foreach ($this->modulesFor($moduleName, $addApp) as $module) {
            $modelsPath = $this->modulePath($module, 'Models');

            if (is_dir($modelsPath)) {
                $paths[] = $modelsPath;
            }
        }

        return array_values(array_unique($paths));
    }

    /**
     * Классы всех Eloquent-моделей модулей и приложения.
     *
     * @return array<int, class-string<Model>>
     */
    public function models(?string $moduleName = null, bool $addApp = false): array
    {
        $models = [];

        foreach ($this->modulesFor($moduleName, $addApp) as $module) {
            $modelsPath = $this->modulePath($module, 'Models');

            if (!is_dir($modelsPath)) {
                continue;
            }

            $root = realpath($modelsPath) ?: $modelsPath;

            foreach (Finder::create()->files()->name('*.php')->in($root) as $file) {
                $relativePath = Str::after($file->getRealPath(), $root . DIRECTORY_SEPARATOR);
                $class = rtrim($module->namespace, '\\')
                    . '\\Models\\'
                    . str_replace(['/', '.php'], ['\\', ''], $relativePath);

                if (!class_exists($class) || !is_subclass_of($class, Model::class)) {
                    continue;
                }

                $models[] = $class;
            }
        }

        sort($models);

        return array_values(array_unique($models));
    }

    /**
     * Классы Eloquent-моделей из произвольных директорий внутри base_path().
     *
     * @param string[] $paths
     *
     * @return array<int, class-string<Model>>
     */
    public function modelsInPaths(array $paths): array
    {
        $models = [];
        $basePath = realpath($this->basePath) ?: rtrim(str_replace('\\', '/', $this->basePath), '/');

        foreach ($paths as $path) {
            if (!is_dir($path)) {
                continue;
            }

            $root = realpath($path) ?: $path;

            foreach (Finder::create()->files()->name('*.php')->in($root) as $file) {
                $relativePath = Str::after($file->getRealPath(), $basePath . DIRECTORY_SEPARATOR);

                if ($relativePath === $file->getRealPath()) {
                    continue;
                }

                $class = ucfirst(str_replace(
                    ['/', '.php'],
                    ['\\', ''],
                    str_replace('\\', '/', $relativePath),
                ));

                if (!class_exists($class) || !is_subclass_of($class, Model::class)) {
                    continue;
                }

                $models[] = $class;
            }
        }

        sort($models);

        return array_values(array_unique($models));
    }

    /**
     * Получает классы сидеров модулей из Database/Seeders (опционально одного модуля).
     *
     * @return array<int, class-string<Seeder>>
     */
    public function seeders(?string $moduleName = null): array
    {
        $modules = $this->modules();

        if ($moduleName !== null) {
            $modules = array_intersect_key($modules, [$moduleName => true]);
        }

        $seeders = [];

        foreach ($modules as $module) {
            $seedersPath = $this->modulePath($module, 'Database', 'Seeders');

            if (!is_dir($seedersPath)) {
                continue;
            }

            $root = realpath($seedersPath) ?: $seedersPath;

            foreach (Finder::create()->files()->name('*.php')->in($root) as $file) {
                $relativePath = Str::after($file->getRealPath(), $root . DIRECTORY_SEPARATOR);
                $class = $module->namespace
                    . 'Database\\Seeders\\'
                    . str_replace(['/', '.php'], ['\\', ''], $relativePath);

                if (!class_exists($class) || !is_subclass_of($class, Seeder::class)) {
                    continue;
                }

                $reflection = new ReflectionClass($class);

                if ($reflection->isAbstract()) {
                    continue;
                }

                $seeders[] = $class;
            }
        }

        sort($seeders);

        return array_values(array_unique($seeders));
    }

    /**
     * Принудительно удаляет кэш манифеста.
     */
    public function clear(): void
    {
        $this->manifest = null;

        if (is_file($this->manifestPath)) {
            @unlink($this->manifestPath);
        }

        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($this->manifestPath, true);
        }
    }

    /**
     * Возвращает манифест из памяти или кэша, пересобирая его при устаревании.
     *
     * @return array{fingerprint: string, modules: array<string, array{name: string, path: string, namespace: string}>, providers: array<int, string>}
     */
    protected function getManifest(): array
    {
        if (!is_null($this->manifest)) {
            return $this->manifest;
        }

        $fingerprint = $this->fingerprint();
        $cached = $this->read();

        if ($cached !== null && ($cached['fingerprint'] ?? null) === $fingerprint) {
            return $this->manifest = $cached;
        }

        $manifest = $this->build($fingerprint);
        $this->write($manifest);

        return $this->manifest = $manifest;
    }

    /**
     * Возвращает отпечаток структуры модулей.
     *
     * Пересчитывается при каждом запуске, но это дешёвая операция: обход
     * директорий modules/* и проверка наличия/метаданных файла провайдера.
     * За счёт этого манифест автоматически обновляется при добавлении,
     * удалении или переименовании модуля/провайдера без ручного сброса кэша.
     */
    protected function fingerprint(): string
    {
        $modulesPath = $this->modulesPath();
        $modules = [];

        if (is_dir($modulesPath)) {
            foreach (new DirectoryIterator($modulesPath) as $dir) {
                if ($dir->isDot() || !$dir->isDir()) {
                    continue;
                }

                $name = $dir->getFilename();
                $providerFile = $dir->getPathname()
                    . DIRECTORY_SEPARATOR . 'Providers'
                    . DIRECTORY_SEPARATOR . 'ModuleServiceProvider.php';

                $modules[$name] = is_file($providerFile)
                    ? (@filemtime($providerFile) ?: 0) . ':' . (@filesize($providerFile) ?: 0)
                    : null;
            }
        }

        ksort($modules);

        return sha1(
            $this->cacheVersion
            . '|' . $this->modulesDir
            . '|' . $this->namespace
            . '|' . json_encode($modules, JSON_THROW_ON_ERROR)
        );
    }

    /**
     * Строит манифест модулей и провайдеров.
     *
     * @return array{fingerprint: string, modules: array<string, array{name: string, path: string, namespace: string}>, providers: array<int, string>}
     */
    protected function build(string $fingerprint): array
    {
        $modules = [];
        $providers = [];
        $modulesPath = $this->modulesPath();

        if (!is_dir($modulesPath)) {
            return [
                'fingerprint' => $fingerprint,
                'modules' => [],
                'providers' => [],
            ];
        }

        $moduleNames = [];

        foreach (new DirectoryIterator($modulesPath) as $dir) {
            if ($dir->isDot() || !$dir->isDir()) {
                continue;
            }

            $moduleNames[] = $dir->getFilename();
        }

        sort($moduleNames);

        foreach ($moduleNames as $name) {
            $namespace = $this->namespace . '\\' . $name . '\\';
            $modules[$name] = [
                'name' => $name,
                'path' => trim(str_replace('\\', '/', $this->modulesDir), '/') . '/' . $name,
                'namespace' => $namespace,
            ];

            $providerFile = $modulesPath
                . DIRECTORY_SEPARATOR . $name
                . DIRECTORY_SEPARATOR . 'Providers'
                . DIRECTORY_SEPARATOR . 'ModuleServiceProvider.php';

            if (!is_file($providerFile)) {
                continue;
            }

            $providerClass = $namespace . 'Providers\\ModuleServiceProvider';

            if (!class_exists($providerClass) || !is_subclass_of($providerClass, ServiceProvider::class)) {
                continue;
            }

            if ((new ReflectionClass($providerClass))->isAbstract()) {
                continue;
            }

            $providers[] = $providerClass;
        }

        return [
            'fingerprint' => $fingerprint,
            'modules' => $modules,
            'providers' => $providers,
        ];
    }

    /**
     * Читает манифест из файла кэша.
     *
     * @return array<string, mixed>|null
     */
    protected function read(): ?array
    {
        if (!is_file($this->manifestPath)) {
            return null;
        }

        try {
            $manifest = $this->files->getRequire($this->manifestPath);
        } catch (Throwable) {
            return null;
        }

        return is_array($manifest) ? $manifest : null;
    }

    /**
     * Записывает манифест в файл кэша.
     *
     * @param array<string, mixed> $manifest
     */
    protected function write(array $manifest): void
    {
        $directory = dirname($this->manifestPath);

        if (!is_dir($directory)) {
            try {
                $this->files->ensureDirectoryExists($directory);
            } catch (Throwable) {
                return;
            }
        }

        if (!is_writable($directory)) {
            return;
        }

        try {
            $this->files->replace(
                $this->manifestPath,
                '<?php return ' . var_export($manifest, true) . ';' . PHP_EOL
            );

            if (function_exists('opcache_invalidate')) {
                @opcache_invalidate($this->manifestPath, true);
            }
        } catch (Throwable) {
            // Если записать кэш не удалось, манифест остаётся доступен в памяти.
        }
    }

    /**
     * Возвращает модули с опциональной фильтрацией по имени и добавлением app.
     *
     * @return array<string, Module>
     */
    protected function modulesFor(?string $moduleName, bool $addApp): array
    {
        $modules = $this->modules($addApp);

        if ($moduleName !== null) {
            $modules = array_intersect_key($modules, [$moduleName => true]);
        }

        return $modules;
    }

    /**
     * Возвращает абсолютный путь к директории модулей.
     */
    protected function modulesPath(): string
    {
        $modulesDir = str_replace('\\', '/', $this->modulesDir);

        if (str_starts_with($modulesDir, '/') || preg_match('/^[A-Za-z]:\//', $modulesDir)) {
            return rtrim($modulesDir, '/');
        }

        return rtrim(str_replace('\\', '/', $this->basePath), '/')
            . '/'
            . trim($modulesDir, '/');
    }
}
