<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Console\Commands;

use Illuminate\Foundation\Console\ComponentMakeCommand;
use Illuminate\Support\Str;
use Keasy9\LaravelModules\Console\Commands\Traits\OverrideMakeCommandTrait;

/**
 * Команда make:component с выбором модуля.
 */
class MakeComponentCommand extends ComponentMakeCommand
{
    use OverrideMakeCommandTrait;

    /**
     * Добавляет namespace модуля к имени представления компонента.
     *
     * Родительская команда подставляет в стаб результат getView() внутри
     * вызова view(), поэтому заменяем уже готовый вызов, а не плейсхолдер.
     *
     * @param string $name Имя класса компонента.
     */
    protected function buildClass($name): string
    {
        $content = parent::buildClass($name);

        if ($this->module && $this->module !== 'app' && ! $this->option('inline')) {
            $content = str_replace(
                "view('{$this->getView()}')",
                "view('" . Str::kebab($this->module) . "::{$this->getView()}')",
                $content
            );
        }

        return $content;
    }
}
