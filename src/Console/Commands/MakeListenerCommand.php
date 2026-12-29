<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Console\Commands;

use Keasy9\LaravelModules\Console\Commands\Traits\OverrideMakeCommandTrait;
use Illuminate\Foundation\Console\ListenerMakeCommand;

/**
 * Команда make:listener с выбором модуля.
 */
class MakeListenerCommand extends ListenerMakeCommand
{
    use OverrideMakeCommandTrait;
}
