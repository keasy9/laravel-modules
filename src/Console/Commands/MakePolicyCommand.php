<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Console\Commands;

use Illuminate\Foundation\Console\PolicyMakeCommand;
use Keasy9\LaravelModules\Console\Commands\Traits\OverrideMakeCommandTrait;

/**
 * Команда make:policy с выбором модуля.
 */
class MakePolicyCommand extends PolicyMakeCommand
{
    use OverrideMakeCommandTrait;
}
