<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Console\Commands;

use Illuminate\Database\Console\Factories\FactoryMakeCommand;
use Illuminate\Support\Str;
use Keasy9\LaravelModules\Console\Commands\Traits\OverrideMakeCommandTrait;

/**
 * Команда make:factory с выбором модуля.
 */
class MakeFactoryCommand extends FactoryMakeCommand
{
    use OverrideMakeCommandTrait;

    /**
     * Возвращает путь к фабрике в выбранном модуле.
     *
     * @param string $name Полное имя класса фабрики.
     */
    protected function getPath($name): string
    {
        if ($this->module) {
            $relative = str_replace('\\', '/', Str::replaceFirst($this->rootNamespace(), '', $name)) . '.php';

            return base_path($this->modules[$this->module]->path)
                . DIRECTORY_SEPARATOR . 'Database'
                . DIRECTORY_SEPARATOR . 'Factories'
                . DIRECTORY_SEPARATOR . $relative;
        }

        return parent::getPath($name);
    }

    /**
     * Добавляет namespace модуля к сгенерированному классу фабрики.
     *
     * @param string $name Полное имя класса фабрики.
     */
    protected function buildClass($name): string
    {
        $stub = parent::buildClass($name);

        if (!$this->module) {
            return $stub;
        }

        $generatedNamespace = $this->getNamespace(
            Str::replaceFirst(
                $this->rootNamespace(),
                'Database\\Factories\\',
                $this->qualifyClass($this->getNameInput()),
            ),
        );

        $desiredNamespace = trim($this->rootNamespace(), '\\') . '\\' . $generatedNamespace;

        return str_replace(
            'namespace ' . $generatedNamespace . ';',
            'namespace ' . $desiredNamespace . ';',
            $stub,
        );
    }
}
