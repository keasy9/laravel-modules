<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Console\Commands;

use Keasy9\LaravelModules\Console\Commands\Traits\OverrideMakeCommandTrait;
use Illuminate\Foundation\Console\ResourceMakeCommand;

/**
 * Команда make:resource с выбором модуля.
 */
class MakeResourceCommand extends ResourceMakeCommand
{
    use OverrideMakeCommandTrait;
}
