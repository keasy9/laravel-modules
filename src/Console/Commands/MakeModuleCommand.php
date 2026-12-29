<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Console\Commands;

use Illuminate\Console\Command;
use Keasy9\LaravelModules\Support\ModuleManifest;

/**
 * Создаёт структуру нового модуля с провайдером и маршрутами.
 */
class MakeModuleCommand extends Command
{
    /**
     * Сигнатура команды.
     *
     * @var string
     */
    protected $signature = 'make:module {moduleName : Имя модуля}';

    /**
     * Описание команды.
     *
     * @var string
     */
    protected $description = 'Создать новый модуль Laravel';

    /**
     * Создаёт директории и файлы нового модуля по стабам пакета.
     */
    public function handle(): int
    {
        $files = $this->laravel['files'];

        $moduleName = (string) $this->input->getArgument('moduleName');

        if (! preg_match('/^[a-zA-Z][a-zA-Z0-9]*$/', $moduleName)) {
            $this->error('Имя модуля должно начинаться с буквы и содержать только буквы и цифры.');

            return static::FAILURE;
        }

        $moduleName = ucfirst($moduleName);
        $modulesDir = trim(str_replace('\\', '/', (string) (config('laravel-modules.path') ?: 'modules')), '/');
        $modulePath = base_path($modulesDir . '/' . $moduleName);
        $stubsPath = dirname(__DIR__, 3) . '/stubs/module';

        if ($files->exists($modulePath)) {
            $this->error("Модуль [{$moduleName}] уже существует: {$modulePath}");

            return static::FAILURE;
        }

        $providerStub = $stubsPath . '/ModuleServiceProvider.php.stub';
        $routeStub = $stubsPath . '/web.php.stub';

        if (! is_file($providerStub) || ! is_file($routeStub)) {
            $this->error("Стабы пакета не найдены: {$stubsPath}");

            return static::FAILURE;
        }

        $files->ensureDirectoryExists($modulePath . '/Providers');
        $files->ensureDirectoryExists($modulePath . '/routes');

        $namespace = ModuleManifest::normalizeNamespace((string) config('laravel-modules.namespace'));

        $render = fn (string $stub): string => str_replace(
            ['{{ moduleName }}', '{{ namespace }}'],
            [$moduleName, $namespace],
            $stub,
        );

        $files->put($modulePath . '/Providers/ModuleServiceProvider.php', $render($files->get($providerStub)));
        $files->put($modulePath . '/routes/web.php', $render($files->get($routeStub)));

        // Сброс кэша манифеста, чтобы новый модуль обнаружился без перезапуска процесса.
        app(ModuleManifest::class)->clear();

        $this->components->info("Модуль [{$moduleName}] создан: {$modulePath}");

        return static::SUCCESS;
    }
}
