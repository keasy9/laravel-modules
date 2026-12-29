<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Console\Commands;

use Keasy9\LaravelModules\Console\Commands\Traits\OverrideMakeCommandTrait;
use Illuminate\Foundation\Console\ConsoleMakeCommand;

/**
 * Команда make:console с выбором модуля.
 */
class MakeConsoleCommand extends ConsoleMakeCommand
{
    use OverrideMakeCommandTrait;
}
