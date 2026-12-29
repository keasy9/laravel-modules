<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Console\Commands;

use Illuminate\Database\Console\Migrations\MigrateMakeCommand;
use Keasy9\LaravelModules\Console\Commands\Traits\OverrideMakeCommandTrait;

/**
 * Команда make:migration с выбором модуля.
 */
class MakeMigrationCommand extends MigrateMakeCommand
{
    use OverrideMakeCommandTrait;

    /**
     * Создаёт команду с зависимостями, которые Laravel биндит под строковыми ключами.
     */
    public function __construct()
    {
        parent::__construct(app('migration.creator'), app('composer'));
    }

    /**
     * Возвращает директорию миграций выбранного модуля.
     */
    protected function getMigrationPath(): string
    {
        if ($this->module && !$this->option('path')) {
            return base_path($this->modules[$this->module]->path)
                . DIRECTORY_SEPARATOR . 'Database'
                . DIRECTORY_SEPARATOR . 'Migrations';
        }

        return parent::getMigrationPath();
    }
}
