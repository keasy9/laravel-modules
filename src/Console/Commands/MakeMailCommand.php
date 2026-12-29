<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Console\Commands;

use Illuminate\Foundation\Console\MailMakeCommand;
use Illuminate\Support\Str;
use Keasy9\LaravelModules\Console\Commands\Traits\OverrideMakeCommandTrait;

/**
 * Команда make:mail с выбором модуля.
 */
class MakeMailCommand extends MailMakeCommand
{
    use OverrideMakeCommandTrait;

    /**
     * Добавляет namespace модуля к имени представления письма.
     *
     * Шаблон письма кладётся в resources/views модуля (через viewPath()),
     * поэтому ссылка на представление в классе письма должна использовать
     * namespace модуля, иначе Laravel будет искать вид в путях приложения.
     *
     * @param string $name Имя класса письма.
     */
    protected function buildClass($name): string
    {
        $content = parent::buildClass($name);

        if ($this->module && $this->module !== 'app'
            && ($this->option('markdown') !== false || $this->option('view') !== false)) {
            $content = str_replace(
                "'{$this->getView()}'",
                "'" . Str::kebab($this->module) . "::{$this->getView()}'",
                $content
            );
        }

        return $content;
    }
}
