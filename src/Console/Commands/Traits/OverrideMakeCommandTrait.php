<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Console\Commands\Traits;

use Illuminate\Support\Str;
use Keasy9\LaravelModules\Dto\Module;
use Keasy9\LaravelModules\Support\ModuleManifest;
use Symfony\Component\Console\Input\InputOption;

use function Laravel\Prompts\select;

/**
 * Добавляет make-командам выбор модуля, в который будет сгенерирован файл.
 */
trait OverrideMakeCommandTrait
{
    /**
     * Список доступных модулей, включая псевдомодуль приложения.
     *
     * @var array<string, Module>
     */
    protected array $modules = [];

    /**
     * Название выбранного модуля.
     */
    protected ?string $module = null;

    /**
     * Добавляет опцию --module ко всем make-командам с этим трейтом.
     */
    protected function configure(): void
    {
        parent::configure();

        $this->addOption(
            'module',
            null,
            InputOption::VALUE_REQUIRED,
            'Модуль, в который будет сгенерирован файл (по умолчанию — приложение)',
        );
    }

    /**
     * Определяет целевой модуль и выполняет родительскую команду.
     *
     * Модуль можно указать явно через --module (полезно в CI и скриптах),
     * в интерактивном режиме модуль выбирается из списка. Без указания
     * модуля поведение полностью совпадает со штатными командами Laravel.
     */
    #[\Override] public function handle(): mixed
    {
        $this->modules = app(ModuleManifest::class)->modules(true);

        $requested = $this->option('module');

        if ($requested !== null) {
            if (! isset($this->modules[$requested])) {
                $this->error(
                    "Модуль [{$requested}] не найден. Доступные модули: "
                    . implode(', ', array_keys($this->modules))
                );

                return static::FAILURE;
            }

            $this->module = $requested === 'app' ? null : $requested;
        } elseif ($this->input->isInteractive()) {
            $list = array_map(fn (Module $module): string => $module->name, $this->modules);

            if ($module = select('Модуль', $list, default: 'app')) {
                $this->module = $module === 'app' ? null : $module;
            }
        }

        return parent::handle();
    }

    /**
     * Возвращает имя модуля для передачи вложенным make-командам.
     */
    protected function moduleForSubcommand(): string
    {
        return $this->module ?? 'app';
    }

    /**
     * Квалифицирует имя модели в namespace моделей выбранного модуля.
     */
    protected function qualifyModel(string $model): string
    {
        if ($this->module) {
            $model = ltrim($model, '\\/');
            $model = str_replace('/', '\\', $model);
            $rootNamespace = $this->rootNamespace();

            if (Str::startsWith($model, $rootNamespace)) {
                return $model;
            }

            return $rootNamespace . 'Models\\' . $model;
        }

        return parent::qualifyModel($model);
    }

    /**
     * Возвращает root namespace выбранного модуля.
     */
    protected function rootNamespace(): string
    {
        if ($this->module) {
            return $this->modules[$this->module]->namespace;
        }

        return parent::rootNamespace();
    }

    /**
     * Возвращает путь к генерируемому файлу в выбранном модуле.
     *
     * @param string $name Полное имя класса.
     */
    protected function getPath($name): string
    {
        if ($this->module) {
            $name = Str::replaceFirst($this->rootNamespace(), '', $name);
            $name = str_replace('\\', '/', $name) . '.php';

            return base_path($this->modules[$this->module]->path) . DIRECTORY_SEPARATOR . $name;
        }

        return parent::getPath($name);
    }

    /**
     * Возвращает путь к представлениям выбранного модуля.
     *
     * @param string $path Относительный путь внутри директории представлений.
     */
    protected function viewPath($path = ''): string
    {
        if ($this->module) {
            $modulePath = base_path($this->modules[$this->module]->path);

            return $modulePath
                . DIRECTORY_SEPARATOR . 'resources'
                . DIRECTORY_SEPARATOR . 'views'
                . ($path ? DIRECTORY_SEPARATOR . $path : '');
        }

        return parent::viewPath($path);
    }
}
