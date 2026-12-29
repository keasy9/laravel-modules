<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Console\Commands;

use Illuminate\Foundation\Console\ModelMakeCommand;
use Illuminate\Support\Str;
use Keasy9\LaravelModules\Console\Commands\Traits\OverrideMakeCommandTrait;

/**
 * Команда make:model с выбором модуля и генерацией сопутствующих файлов в том же модуле.
 */
class MakeModelCommand extends ModelMakeCommand
{
    use OverrideMakeCommandTrait;

    /**
     * Модели модулей всегда располагаются в подпапке Models модуля.
     *
     * Родительская команда ориентируется на наличие app/Models в приложении,
     * что не имеет отношения к конвенции модулей: без этой правки модель
     * попадала бы в корень модуля, когда в приложении нет папки app/Models.
     *
     * @param string $rootNamespace Корневой namespace.
     */
    protected function getDefaultNamespace($rootNamespace): string
    {
        if ($this->module) {
            return $rootNamespace . '\\Models';
        }

        return parent::getDefaultNamespace($rootNamespace);
    }

    /**
     * Создаёт фабрику модели в выбранном модуле.
     */
    protected function createFactory(): void
    {
        $factory = Str::studly($this->argument('name'));

        $this->call('make:factory', [
            'name' => "{$factory}Factory",
            '--model' => $this->qualifyClass($this->getNameInput()),
            '--module' => $this->moduleForSubcommand(),
        ]);
    }

    /**
     * Создаёт миграцию модели в выбранном модуле.
     */
    protected function createMigration(): void
    {
        $table = Str::snake(Str::pluralStudly(class_basename($this->argument('name'))));

        if ($this->option('pivot')) {
            $table = Str::singular($table);
        }

        $this->call('make:migration', [
            'name' => "create_{$table}_table",
            '--create' => $table,
            '--module' => $this->moduleForSubcommand(),
        ]);
    }

    /**
     * Создаёт сидер модели в выбранном модуле.
     */
    protected function createSeeder(): void
    {
        $seeder = Str::studly(class_basename($this->argument('name')));

        $this->call('make:seeder', [
            'name' => "{$seeder}Seeder",
            '--module' => $this->moduleForSubcommand(),
        ]);
    }

    /**
     * Создаёт контроллер модели в выбранном модуле.
     */
    protected function createController(): void
    {
        $controller = Str::studly(class_basename($this->argument('name')));

        $modelName = $this->qualifyClass($this->getNameInput());

        $this->call('make:controller', array_filter([
            'name' => "{$controller}Controller",
            '--model' => $this->option('resource') || $this->option('api') ? $modelName : null,
            '--api' => $this->option('api'),
            '--requests' => $this->option('requests') || $this->option('all'),
            '--test' => $this->option('test'),
            '--pest' => $this->option('pest'),
            '--module' => $this->moduleForSubcommand(),
        ]));
    }

    /**
     * Создаёт form request классы модели в выбранном модуле.
     */
    protected function createFormRequests(): void
    {
        $request = Str::studly(class_basename($this->argument('name')));

        $this->call('make:request', [
            'name' => "Store{$request}Request",
            '--module' => $this->moduleForSubcommand(),
        ]);

        $this->call('make:request', [
            'name' => "Update{$request}Request",
            '--module' => $this->moduleForSubcommand(),
        ]);
    }

    /**
     * Создаёт политику модели в выбранном модуле.
     */
    protected function createPolicy(): void
    {
        $policy = Str::studly(class_basename($this->argument('name')));

        $this->call('make:policy', [
            'name' => "{$policy}Policy",
            '--model' => $this->qualifyClass($this->getNameInput()),
            '--module' => $this->moduleForSubcommand(),
        ]);
    }

    /**
     * Подставляет namespace фабрики выбранного модуля в docblock модели.
     *
     * @return array<string, string>
     */
    protected function buildFactoryReplacements(): array
    {
        if (!$this->module) {
            return parent::buildFactoryReplacements();
        }

        $replacements = [];

        if ($this->option('factory') || $this->option('all')) {
            $modelClass = $this->qualifyClass($this->getNameInput());
            $modelRelative = Str::after($modelClass, $this->rootNamespace());
            $modelRelative = Str::replaceFirst('Models\\', '', $modelRelative);

            $factoryNamespace = '\\' . trim($this->rootNamespace(), '\\')
                . '\\Database\\Factories\\'
                . $modelRelative
                . 'Factory';

            $factoryCode = <<<EOT
            /** @use HasFactory<$factoryNamespace> */
                use HasFactory;
            EOT;

            $replacements['{{ factory }}'] = $factoryCode;
            $replacements['{{ factoryImport }}'] = 'use Illuminate\Database\Eloquent\Factories\HasFactory;';
        } else {
            $replacements['{{ factory }}'] = '//';
            $replacements["{{ factoryImport }}\n"] = '';
            $replacements["{{ factoryImport }}\r\n"] = '';
        }

        return $replacements;
    }
}
