<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Console\Commands;

use Illuminate\Database\Console\Seeds\SeederMakeCommand;
use Illuminate\Support\Str;
use Keasy9\LaravelModules\Console\Commands\Traits\OverrideMakeCommandTrait;

/**
 * Команда make:seeder с выбором модуля.
 */
class MakeSeederCommand extends SeederMakeCommand
{
    use OverrideMakeCommandTrait;

    /**
     * Возвращает root namespace сидеров выбранного модуля.
     */
    protected function rootNamespace(): string
    {
        if ($this->module) {
            return trim($this->modules[$this->module]->namespace, '\\') . '\\Database\\Seeders\\';
        }

        return parent::rootNamespace();
    }

    /**
     * Возвращает путь к сидеру в выбранном модуле.
     *
     * @param string $name Полное имя класса сидера.
     */
    protected function getPath($name): string
    {
        if ($this->module) {
            $relative = str_replace('\\', '/', Str::replaceFirst($this->rootNamespace(), '', $name)) . '.php';

            return base_path($this->modules[$this->module]->path)
                . DIRECTORY_SEPARATOR . 'Database'
                . DIRECTORY_SEPARATOR . 'Seeders'
                . DIRECTORY_SEPARATOR . $relative;
        }

        return parent::getPath($name);
    }
}
