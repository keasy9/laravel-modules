<?php

declare(strict_types=1);

namespace Keasy9\LaravelModules\Console\Commands;

use Keasy9\LaravelModules\Console\Commands\Traits\OverrideMakeCommandTrait;
use Illuminate\Foundation\Console\RequestMakeCommand;

/**
 * Команда make:request с выбором модуля.
 */
class MakeRequestCommand extends RequestMakeCommand
{
    use OverrideMakeCommandTrait;
}
